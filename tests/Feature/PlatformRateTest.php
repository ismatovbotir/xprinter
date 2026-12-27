<?php

namespace Tests\Feature;

use App\Models\CompanyProduct;
use App\Models\SiteSetting;
use App\Services\Pricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Spatie\Activitylog\Models\Activity;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

/** The platform USD rate: header window in the admin panel and the daily question in Telegram. */
class PlatformRateTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['services.telegram.bot_token' => 'test-token', 'services.telegram.bot_username' => 'xp_test_bot']);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
        SiteSetting::saveUsdRate(12800);
    }

    private function press(string $data, int $from = 77, ?int $chat = null): void
    {
        $this->postJson(route('telegram.webhook'), ['callback_query' => [
            'id' => 'cb', 'from' => ['id' => $from], 'data' => $data, 'message' => ['message_id' => 5, 'chat' => ['id' => $chat ?? $from]],
        ]])->assertNoContent();
    }

    private function say(string $text): void
    {
        $this->postJson(route('telegram.webhook'), ['message' => ['chat' => ['id' => 77], 'from' => ['id' => 77], 'text' => $text]])->assertNoContent();
    }

    private function last(): array
    {
        return collect(Http::recorded())->last()[0]->data();
    }

    public function test_admin_changes_the_rate_in_the_header_window(): void
    {
        $item = CompanyProduct::create(['company_id' => $this->makeCompany()->id, 'product_id' => $this->makeProduct()->id]);
        $item->prices()->create(['type' => 'retail', 'value' => 100, 'currency' => 'usd']);
        $admin = $this->makeAdmin();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('12 800')->assertSee('usd-rate-dialog', false);
        $this->from(route('admin.dashboard'))->put(route('admin.usd-rate.update'), ['usd_rate' => '12 900'])->assertRedirect(route('admin.dashboard'));

        $this->assertSame(12900, Pricing::usdRate());
        $this->assertSame(1290000, $item->fresh()->showcase_price);
        $this->assertTrue(Activity::where('log_name', 'rates')->latest('id')->first()->causer->is($admin));

        $this->put(route('admin.usd-rate.update'), ['usd_rate' => '129'])->assertSessionHasErrorsIn('usdRate', 'usd_rate');
        $this->assertSame(12900, Pricing::usdRate());

        $this->actingAs($this->makeOwnerWithCompany())->put(route('admin.usd-rate.update'), ['usd_rate' => 13000])->assertForbidden();
    }

    public function test_bot_asks_admins_every_morning_and_keep_confirms(): void
    {
        $this->makeUser('admin', null, ['telegram_chat_id' => '77']);
        $this->makeUser('owner', $this->makeCompany(), ['telegram_chat_id' => '88']);
        SiteSetting::current()->forceFill(['usd_rate_checked_at' => now()->subDay()])->save();
        SiteSetting::forgetCache();

        $this->artisan('rates:ask-admin');
        Http::assertSentCount(1);
        $this->assertSame('77', (string) $this->last()['chat_id']);
        $this->assertStringContainsString('12 800', $this->last()['text']);
        $this->assertStringContainsString('rate:keep:12800', $this->last()['reply_markup']);

        $this->press('rate:keep:12800');
        $this->assertStringContainsString("o'zgarmadi", $this->last()['text']);
        $this->assertTrue(SiteSetting::current()->usd_rate_checked_at->isToday());
        $this->assertSame(12800, Pricing::usdRate());
    }

    public function test_admin_enters_a_new_rate_in_the_bot_and_confirms_it(): void
    {
        $admin = $this->makeUser('admin', null, ['telegram_chat_id' => '77']);

        $this->press('rate:edit');
        $this->say('salom');
        $this->assertStringContainsString('butun son', $this->last()['text']);
        $this->say('12 950');
        $this->assertStringContainsString('12 800 → 12 950', $this->last()['text']);
        $this->assertSame(12800, Pricing::usdRate());   // not before the confirmation

        $this->press('rate:set:12950');
        $this->assertSame(12950, Pricing::usdRate());
        $this->assertTrue(Activity::where('log_name', 'rates')->latest('id')->first()->causer->is($admin));

        // Yesterday's "keep" button must not bring the old rate back.
        $this->press('rate:keep:12800');
        $this->assertSame(12950, Pricing::usdRate());
        $this->press('rate:set:5');
        $this->assertSame(12950, Pricing::usdRate());
    }

    public function test_only_an_admin_in_a_private_chat_can_change_the_rate(): void
    {
        $this->makeUser('owner', $this->makeCompany(), ['telegram_chat_id' => '88']);
        $this->makeUser('admin', null, ['telegram_chat_id' => '77']);

        $this->press('rate:set:20000', 88);
        $this->press('rate:set:20000', 99);
        $this->press('rate:set:20000', 88, 77);
        $this->press('rate:set:20000', 77, -100500);   // a group
        $this->assertSame(12800, Pricing::usdRate());
    }
}
