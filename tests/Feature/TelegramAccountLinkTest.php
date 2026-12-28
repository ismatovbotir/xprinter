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

        $this->actingAs($owner)->get(route('marketplace.pending'))->assertOk()->assertSee('t.me/xp_test_bot?start=u_', false)->assertSee('<svg', false);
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
