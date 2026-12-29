<?php

namespace Tests\Feature;

use App\Livewire\ChatWidget;
use App\Models\AiSetting;
use App\Models\Country;
use App\Models\Customer;
use App\Models\Region;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Livewire\Livewire;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

/** Site chat asks for contacts first, remembers the browser, limits messages, links to Telegram. */
class ChatContactTest extends TestCase
{
    use RefreshDatabase, MakesCompanies;

    private Country $uz;
    private Region $region;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $this->uz = Country::create(['code' => 'UZ']);
        $this->region = Region::create(['country_id' => $this->uz->id]);
    }

    public function test_guest_types_the_question_first_and_gets_the_answer_after_the_contact(): void
    {
        $chat = Livewire::test(ChatWidget::class)->assertSet('customerName', null)->assertDontSee(__('chat_ask.contact'))
            ->call('send')->assertHasErrors('input')->assertSet('asking', false)
            ->set('input', 'Qaysi printer kerak?')->call('send')
            ->assertSet('asking', true)->assertSet('pending', false)->assertSet('messages', [])   // nothing goes to the model yet
            ->assertSee(__('chat_ask.contact'));
        $chat->call('answer')->assertSet('messages', []);

        $chat->call('editQuestion')->assertSet('asking', false)->assertSet('input', 'Qaysi printer kerak?')->call('send')
            ->set('firstName', 'Botir')->set('phone', '90 123-45-67')->set('consent', true)
            ->call('saveContact')->assertHasNoErrors()
            ->assertSet('customerName', 'Botir')->assertSet('asking', false)->assertSet('pending', true)->assertSet('input', '')
            ->assertSet('messages', [['role' => 'user', 'content' => 'Qaysi printer kerak?']])
            ->assertDispatched('chatbot-pending');
    }

    public function test_contact_form_saves_customer_and_sets_cookie(): void
    {
        Livewire::test(ChatWidget::class)
            ->set('regionId', $this->region->id)
            ->set('firstName', 'Botir')
            ->set('phone', '90 123-45-67')
            ->set('consent', true)
            ->call('saveContact')
            ->assertHasNoErrors()
            ->assertSet('customerName', 'Botir');

        $customer = Customer::firstOrFail();
        $this->assertSame('+998901234567', $customer->phone);
        $this->assertSame($this->region->id, $customer->region_id);
        $this->assertSame($this->uz->id, $customer->country_id);
        $this->assertNotNull($customer->consent_at);
        $this->assertNotNull($customer->token_hash);
        $this->assertTrue(collect(\Illuminate\Support\Facades\Cookie::getQueuedCookies())
            ->contains(fn ($c) => $c->getName() === Customer::COOKIE && $c->isHttpOnly()));
    }

    public function test_contact_form_validates_name_phone_and_consent(): void
    {
        Livewire::test(ChatWidget::class)->call('saveContact')->assertHasErrors(['firstName', 'phone', 'consent'])->assertHasNoErrors('regionId');

        foreach (['12345', '7 701 123 45 67', '+99890123'] as $phone) {
            Livewire::test(ChatWidget::class)->set('firstName', 'A')->set('phone', $phone)->set('consent', true)
                ->call('saveContact')->assertHasErrors(['phone']);
        }
        $this->assertSame(0, Customer::count());

        // Another country, written with "+".
        Livewire::test(ChatWidget::class)->set('firstName', 'A')->set('phone', '+7 701 123 45 67')->set('consent', true)
            ->call('saveContact')->assertHasNoErrors();
        $this->assertNull(Customer::sole()->country_id);
    }

    public function test_returning_visitor_is_greeted_by_name(): void
    {
        $token = Customer::create(['first_name' => 'Dilnoza', 'phone' => '+998935554433'])->issueToken();

        Livewire::withCookie(Customer::COOKIE, $token)->test(ChatWidget::class)
            ->assertSet('customerName', 'Dilnoza');

        Livewire::withCookie(Customer::COOKIE, str_repeat('x', 48))->test(ChatWidget::class)
            ->assertSet('customerName', null);
    }

    public function test_same_phone_reuses_one_customer_record(): void
    {
        Customer::create(['first_name' => 'Old', 'last_name' => 'Karimov', 'phone' => '+998901234567', 'region_id' => $this->region->id]);

        Livewire::test(ChatWidget::class)
            ->set('firstName', 'New')
            ->set('phone', '+998 90 123 45 67')->set('consent', true)
            ->call('saveContact');

        $this->assertSame(1, Customer::count());
        $this->assertSame('New', Customer::first()->first_name);
        $this->assertSame($this->region->id, Customer::first()->region_id);   // what was known stays
    }

    public function test_daily_message_limit_per_customer(): void
    {
        AiSetting::current()->update(['customer_daily_messages' => 2]);
        AiSetting::forgetCache();
        $customer = Customer::create(['first_name' => 'Ali', 'phone' => '+998901112233']);
        $token = $customer->issueToken();

        $c = Livewire::withCookie(Customer::COOKIE, $token)->test(ChatWidget::class);
        foreach ([1, 2] as $i) {
            $c->set('input', "savol {$i}")->call('send')->assertSet('pending', true)->call('answer');
        }
        $c->set('input', 'savol 3')->call('send')->assertSet('pending', false);

        $messages = $c->get('messages');
        $this->assertCount(2, array_filter($messages, fn ($m) => str_starts_with($m['content'], 'savol')));
        $this->assertStringContainsString('chat.limit_reached', end($messages)['content']);
        $this->assertCount(0, array_filter($messages, fn ($m) => $m['content'] === 'savol 3'));
    }

    public function test_message_length_is_limited(): void
    {
        $token = Customer::create(['first_name' => 'Ali', 'phone' => '+998901112233'])->issueToken();

        Livewire::withCookie(Customer::COOKIE, $token)->test(ChatWidget::class)
            ->set('input', str_repeat('a', ChatWidget::MAX_LENGTH + 1))
            ->call('send')
            ->assertHasErrors(['input']);
    }

    public function test_signed_in_users_skip_the_form(): void
    {
        $this->actingAs($this->makeAdmin());

        Livewire::test(ChatWidget::class)->assertNotSet('customerName', null);
    }

    public function test_telegram_deep_link_asks_only_for_phone_and_verifies_it(): void
    {
        config(['services.telegram.bot_username' => 'xp_test_bot', 'services.telegram.bot_token' => 'x']);
        \Illuminate\Support\Facades\Http::fake();
        $customer = Customer::create(['first_name' => 'Ali', 'last_name' => 'Valiyev', 'phone' => '+998901112233']);
        $token = $customer->issueToken();

        $url = Livewire::withCookie(Customer::COOKIE, $token)->test(ChatWidget::class)->instance()->telegramUrl();
        $this->assertMatchesRegularExpression('~^https://t\.me/xp_test_bot\?start=c_[A-Za-z0-9]{24}$~', $url);
        $payload = substr($url, strpos($url, 'start=') + 6);

        $this->postJson(route('telegram.webhook'), ['message' => ['chat' => ['id' => 555], 'from' => ['id' => 555], 'text' => "/start {$payload}"]])->assertNoContent();
        $this->postJson(route('telegram.webhook'), ['message' => ['chat' => ['id' => 555], 'from' => ['id' => 555],
            'contact' => ['user_id' => 555, 'phone_number' => '998901112233', 'first_name' => 'Ali']]])->assertNoContent();

        $customer->refresh();
        $this->assertSame('555', $customer->telegram_chat_id);
        $this->assertTrue($customer->phone_verified);
        $this->assertSame('Valiyev', User::where('telegram_chat_id', '555')->value('last_name'));
    }

    public function test_admin_sees_and_exports_customers(): void
    {
        Customer::create(['first_name' => '=HYPERLINK("x")', 'phone' => '+998901112233', 'region_id' => $this->region->id]);
        $this->actingAs($this->makeAdmin());

        $this->get(route('admin.customers.index'))->assertOk()->assertSee('+998901112233');

        $csv = $this->get(route('admin.customers.export'))->assertOk()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }
}
