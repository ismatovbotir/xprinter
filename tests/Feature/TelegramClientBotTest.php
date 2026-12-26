<?php

namespace Tests\Feature;

use App\Models\Country;
use App\Models\Customer;
use App\Models\Region;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Telegram client bot: language → first name → last name → region → phone share. */
class TelegramClientBotTest extends TestCase
{
    use RefreshDatabase;

    private Region $samarkand;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['services.telegram.bot_token' => 'test-token']);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);

        $uz = Country::create(['code' => 'UZ']);
        $this->samarkand = Region::create(['country_id' => $uz->id]);
        $this->samarkand->translations()->createMany([
            ['lang' => 'uz', 'name' => 'Samarqand viloyati'],
            ['lang' => 'ru', 'name' => 'Самаркандская область'],
            ['lang' => 'en', 'name' => 'Samarkand Region'],
        ]);
    }

    private function say(string $text): void
    {
        $this->postJson(route('telegram.webhook'), ['message' => ['chat' => ['id' => 77], 'from' => ['id' => 77], 'text' => $text]])->assertNoContent();
    }

    private function lastSentText(): string
    {
        $sent = collect(Http::recorded())->map(fn ($pair) => $pair[0])->filter(fn (Request $r) => str_contains($r->url(), 'sendMessage'));

        return (string) ($sent->last()?->data()['text'] ?? '');
    }

    public function test_full_registration_in_russian_with_region(): void
    {
        $this->say('/start');
        $this->assertStringContainsString('Выберите язык', $this->lastSentText());

        $this->say('🇷🇺 Русский');
        $this->assertStringContainsString('имя', $this->lastSentText());

        $this->say('Иван');
        $this->say('Петров');
        $this->assertStringContainsString('области', $this->lastSentText());

        $this->say('Неизвестная область');
        $this->assertStringContainsString('выберите область', $this->lastSentText());

        $this->say('Самаркандская область');
        $this->assertStringContainsString('номером', $this->lastSentText());

        $this->postJson(route('telegram.webhook'), ['message' => ['chat' => ['id' => 77], 'from' => ['id' => 77],
            'contact' => ['user_id' => 77, 'phone_number' => '998935550011']]])->assertNoContent();

        $user = User::where('telegram_chat_id', '77')->firstOrFail();
        $this->assertSame(['Иван', 'Петров', 'ru', 'client'], [$user->name, $user->last_name, $user->lang, $user->role]);

        $customer = Customer::where('phone', '+998935550011')->firstOrFail();
        $this->assertSame($this->samarkand->id, $customer->region_id);
        $this->assertSame('telegram', $customer->source);
        $this->assertSame('ru', $customer->lang);
        $this->assertTrue($customer->phone_verified);
        $this->assertSame('77', $customer->telegram_chat_id);
    }

    public function test_other_country_skips_region(): void
    {
        $this->say('/start');
        $this->say("🇺🇿 O'zbekcha");
        $this->say('Ali');
        $this->say('Valiyev');
        $this->say('🌍 Boshqa davlat');
        $this->postJson(route('telegram.webhook'), ['message' => ['chat' => ['id' => 77], 'from' => ['id' => 77],
            'contact' => ['user_id' => 77, 'phone_number' => '+77011234567']]]);

        $this->assertNull(Customer::where('phone', '+77011234567')->value('region_id'));
    }

    public function test_daily_limit_in_telegram(): void
    {
        \App\Models\AiSetting::current()->update(['customer_daily_messages' => 1]);
        \App\Models\AiSetting::forgetCache();
        User::factory()->create(['role' => 'client', 'telegram_chat_id' => '77', 'lang' => 'uz']);

        $this->say('Salom');
        $this->say('Yana savol');

        $this->assertStringContainsString('limiti tugadi', $this->lastSentText());
        $this->assertSame(2, \App\Models\ClientMessage::where('sender', 'client')->count());
    }
}
