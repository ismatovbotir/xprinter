<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\Channels\TelegramChannel;
use App\Notifications\NewLead;
use App\Models\Lead;
use App\Services\TelegramLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

/** Cabinet QR → bot: language → phone share; linked only when the phone matches. */
class TelegramAccountLinkTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['services.telegram.bot_token' => 'test-token', 'services.telegram.bot_username' => 'xp_test_bot']);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
    }

    private function send(array $message): void
    {
        $this->postJson(route('telegram.webhook'), ['message' => $message + ['chat' => ['id' => 77], 'from' => ['id' => 77]]])->assertNoContent();
    }

    private function sharePhone(string $phone): void
    {
        $this->send(['contact' => ['user_id' => 77, 'phone_number' => $phone]]);
    }

    private function lastText(): string
    {
        return (string) (collect(Http::recorded())->last()[0]->data()['text'] ?? '');
    }

    private function openQr(User $user): void
    {
        $this->send(['text' => '/start '.explode('?start=', TelegramLink::urlFor($user))[1]]);
    }

    public function test_matching_phone_links_and_greets_by_cabinet_name(): void
    {
        $company = $this->makeCompany(['status' => 'pending']);
        $owner = $this->makeUser('owner', $company, ['name' => 'Botir <b>', 'last_name' => 'Aliyev', 'phone' => '+998901234567']);
        $buyer = $this->makeUser('client', null, ['telegram_chat_id' => '77']);

        $this->actingAs($owner)->get(route('marketplace.telegram'))->assertOk()->assertSee('t.me/xp_test_bot?start=u_', false)->assertSee('<svg', false);
        $this->openQr($owner);
        $this->send(['text' => '🇷🇺 Русский']);
        $this->assertStringContainsString('который вы указали в кабинете', $this->lastText());
        $this->sharePhone('998901234567');

        $this->assertSame(['77', 'ru'], [$owner->fresh()->telegram_chat_id, $owner->fresh()->lang]);
        $this->assertNull($buyer->fresh()->telegram_chat_id);
        $this->assertStringContainsString('Здравствуйте, Botir &lt;b&gt; Aliyev!', $this->lastText());
        $this->assertStringContainsString('на проверке', $this->lastText());
        $this->actingAs($owner->fresh())->getJson(route('telegram.link.status'))->assertExactJson(['connected' => true]);

        $this->actingAs($owner->fresh())->delete(route('telegram.link.destroy'))->assertRedirect();
        $this->assertNull($owner->fresh()->telegram_chat_id);
    }

    public function test_profile_window_asks_for_the_phone_then_shows_the_qr_and_links_on_match(): void
    {
        foreach ([$this->makeUser('owner', $this->makeCompany(), ['phone' => null]), $this->makeUser('admin', null, ['phone' => null])] as $i => $user) {
            $this->actingAs($user)->get(route('profile.edit'))->assertOk()
                ->assertSee('id="telegram-dialog"', false)->assertSee('name="tg_phone"', false)->assertDontSee('?start=u_', false);
            $this->patch(route('telegram.link.phone'), ['tg_phone' => '12'])->assertSessionHasErrors('tg_phone', null, 'telegramPhone');
            $this->assertNull($user->fresh()->phone);

            $this->from(route('profile.edit'))->patch(route('telegram.link.phone'), ['tg_phone' => "90 123 45 6{$i}"])->assertRedirect(route('profile.edit'));
            $this->assertSame("+99890123456{$i}", $user->fresh()->phone);
            $this->get(route('profile.edit'))->assertSee('?start=u_', false)->assertSee('<svg', false)->assertSee("+99890123456{$i}")->assertSee('dialog.showModal(); ', false);

            $this->openQr($user->fresh());
            $this->send(['text' => 'uz']);
            $this->sharePhone("99890123456{$i}");
            $this->assertSame('77', $user->fresh()->telegram_chat_id);
            $this->actingAs($user->fresh())->get(route('profile.edit'))->assertDontSee('telegram-dialog');
        }
    }

    public function test_owner_is_kept_at_the_telegram_step_until_the_number_matches(): void
    {
        $this->post(route('register'), ['name' => 'Ali', 'last_name' => 'Valiyev', 'phone' => '90 123 45 67', 'email' => 'new@example.com',
            'password' => 'Str0ng-pass-91!', 'password_confirmation' => 'Str0ng-pass-91!', 'lang' => 'uz'])->assertRedirect('/marketplace/telegram');
        $owner = User::where('email', 'new@example.com')->firstOrFail();
        $this->actingAs($owner);

        foreach (['marketplace.onboarding', 'marketplace.pending', 'marketplace.dashboard', 'marketplace.assortiment.index', 'marketplace.terms.show'] as $page) {
            $this->get(route($page))->assertRedirect(route('marketplace.telegram'));
        }
        $this->post(route('marketplace.onboarding.store'), ['name' => 'X'])->assertRedirect(route('marketplace.telegram'));
        $this->getJson(route('marketplace.onboarding.company-info', ['inn' => '123456789']))->assertForbidden();
        $this->assertSame(0, \App\Models\Company::count());
        $this->get(route('marketplace.telegram'))->assertOk()->assertSee('?start=u_', false)->assertDontSee(route('marketplace.onboarding'));
        $this->get(route('profile.edit'))->assertOk();

        $this->openQr($owner);
        $this->send(['text' => 'uz']);
        $this->sharePhone('998909999999');
        $this->actingAs($owner->fresh())->get(route('marketplace.onboarding'))->assertRedirect(route('marketplace.telegram'));

        $this->openQr($owner);
        $this->send(['text' => 'uz']);
        $this->sharePhone('998901234567');
        $this->assertStringContainsString('tekshiruvga yuboring', $this->lastText());
        $this->actingAs($owner->fresh())->get(route('marketplace.telegram'))->assertRedirect('/marketplace/onboarding');
        $this->get(route('marketplace.onboarding'))->assertOk();

        // A missing surname is asked for, the confirmed number is not and can't be replaced here.
        $owner->fresh()->update(['last_name' => null]);
        $this->actingAs($owner->fresh())->get(route('marketplace.onboarding'))->assertSee('name="last_name"', false)->assertDontSee('name="mobile"', false);
        $this->post(route('marketplace.onboarding.store'), ['name' => 'OOO Ali', 'brand' => 'Ali', 'inn' => '123456789', 'phone' => '+998712000000', 'types' => ['retail'],
            'city_id' => $this->makeCity()->id, 'first_name' => 'Ali', 'last_name' => 'Karimov', 'mobile' => '90 000 00 00'])->assertRedirect(route('marketplace.pending'));
        $this->assertSame(['Karimov', '+998901234567'], [$owner->fresh()->last_name, $owner->fresh()->phone]);
    }

    public function test_approved_owner_needs_telegram_too_but_operators_and_sites_without_a_bot_do_not(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $this->actingAs($owner)->get(route('marketplace.dashboard'))->assertRedirect(route('marketplace.telegram'));
        $this->get(route('marketplace.telegram'))->assertOk()->assertDontSee(route('marketplace.assortiment.index'));
        $this->actingAs($this->makeUser('user', $owner->company))->get(route('marketplace.dashboard'))->assertOk();
        $this->get(route('marketplace.telegram'))->assertForbidden();

        config(['services.telegram.bot_token' => null, 'services.telegram.bot_username' => null]);
        $this->app->forgetInstance(\App\Services\TelegramBotService::class);
        $this->actingAs($owner->fresh())->get(route('marketplace.dashboard'))->assertOk();
    }

    public function test_step_says_when_telegram_does_not_answer(): void
    {
        config(['services.telegram.bot_username' => null, 'services.telegram.bot_token' => 'dead-token']);
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['*' => Http::response(['ok' => false], 500)]);

        $this->actingAs($this->makeOwnerWithCompany())->get(route('marketplace.telegram'))->assertOk()->assertSee(__('telegram_link.unavailable'));
    }

    public function test_bot_username_is_found_from_the_token(): void
    {
        config(['services.telegram.bot_username' => null, 'services.telegram.bot_token' => 'other-token']);
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake(['api.telegram.org/botother-token/getMe' => Http::response(['ok' => true, 'result' => ['username' => 'found_bot']])]);
        $owner = $this->makeUser('owner', $this->makeCompany());

        $this->assertStringStartsWith('https://t.me/found_bot?start=u_', TelegramLink::urlFor($owner));
        TelegramLink::urlFor($owner);
        Http::assertSentCount(1);
    }

    public function test_other_phone_or_expired_code_does_not_link(): void
    {
        $owner = $this->makeUser('owner', $this->makeCompany(), ['phone' => '+998901234567']);

        $this->openQr($owner);
        $this->send(['text' => 'uz']);
        $this->sharePhone('998909999999');
        $this->assertNull($owner->fresh()->telegram_chat_id);
        $this->assertStringContainsString('mos kelmadi', $this->lastText());

        $this->send(['text' => '/start u_'.str_repeat('x', 24)]);
        $this->assertStringContainsString('expired', $this->lastText());
        $this->assertSame(1, User::count());
    }

    public function test_dealer_who_opens_the_bot_without_qr_is_linked_too(): void
    {
        $owner = $this->makeUser('owner', $this->makeCompany(), ['phone' => '+998901234567', 'lang' => 'en']);
        $this->sharePhone('998901234567');
        $this->assertSame(['77', 'en'], [$owner->fresh()->telegram_chat_id, $owner->fresh()->lang]);
        $this->assertSame(1, User::count());
    }

    public function test_alert_is_in_the_users_language_and_escaped(): void
    {
        $owner = $this->makeUser('owner', $this->makeCompany(), ['telegram_chat_id' => '77', 'lang' => 'ru']);
        $lead = Lead::create(['company_id' => $owner->company_id, 'type' => 'dealer', 'source' => 'partner_page', 'name' => 'A <3', 'phone' => '+998900000000', 'status' => 'new']);

        $this->assertContains(TelegramChannel::class, (new NewLead($lead))->via($owner));
        $owner->notifyNow(new NewLead($lead));

        $text = collect(Http::recorded())->map(fn ($p) => $p[0]->data()['text'] ?? '')->last();
        $this->assertStringContainsString('Новая заявка', $text);
        $this->assertStringContainsString('A &lt;3', $text);
    }

    private function press(string $data, int $from = 77): void
    {
        $this->postJson(route('telegram.webhook'), ['callback_query' => ['id' => '1', 'data' => $data, 'from' => ['id' => $from],
            'message' => ['message_id' => 5, 'chat' => ['id' => $from]]]])->assertNoContent();
    }

    public function test_buyer_of_the_bot_who_registers_a_cabinet_is_asked_and_linked_on_yes(): void
    {
        $buyer = $this->makeUser('client', null, ['telegram_chat_id' => '77', 'phone' => '+998901234567', 'lang' => 'uz']);
        $this->post(route('register'), ['name' => 'Ali', 'last_name' => 'Valiyev', 'phone' => '90 123 45 67', 'email' => 'dealer@example.com',
            'password' => 'Str0ng-pass-91!', 'password_confirmation' => 'Str0ng-pass-91!', 'lang' => 'ru'])->assertSessionHasNoErrors();
        $owner = User::where('email', 'dealer@example.com')->firstOrFail();

        $this->assertStringContainsString('de***@example.com', $this->lastText());
        $this->assertNull($owner->telegram_chat_id);

        $this->press("acc:yes:{$owner->id}", 88);   // another chat can't confirm
        $this->assertNull($owner->fresh()->telegram_chat_id);

        $this->press("acc:yes:{$owner->id}");
        $this->assertSame(['77', 'ru'], [$owner->fresh()->telegram_chat_id, $owner->fresh()->lang]);
        $this->assertNull($buyer->fresh()->telegram_chat_id);
    }

    public function test_after_no_the_bot_does_not_ask_again(): void
    {
        $this->makeUser('client', null, ['telegram_chat_id' => '77', 'phone' => '+998901234567', 'lang' => 'uz']);
        $owner = $this->makeUser('owner', $this->makeCompany(), ['phone' => '+998901234567', 'email' => 'dealer@example.com']);

        $this->send(['text' => '/start']);
        $this->assertStringContainsString('Bu sizmisiz?', $this->lastText());

        $this->press("acc:no:{$owner->id}");
        $this->assertNull($owner->fresh()->telegram_chat_id);
        $this->send(['text' => '/start']);
        $this->assertStringNotContainsString('Bu sizmisiz?', $this->lastText());
    }

    public function test_a_different_number_is_never_asked_or_linked(): void
    {
        $this->makeUser('client', null, ['telegram_chat_id' => '77', 'phone' => '+998901111111']);
        $owner = $this->makeUser('owner', $this->makeCompany(), ['phone' => '+998901234567']);

        $this->send(['text' => '/start']);
        $this->assertStringNotContainsString('Bu sizmisiz?', $this->lastText());
        $this->press("acc:yes:{$owner->id}");
        $this->assertNull($owner->fresh()->telegram_chat_id);
    }
}
