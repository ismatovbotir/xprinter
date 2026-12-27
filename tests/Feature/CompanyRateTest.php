<?php

namespace Tests\Feature;

use App\Models\CompanyProduct;
use App\Models\Product;
use App\Models\Rate;
use App\Models\SiteSetting;
use App\Models\User;
use App\Notifications\Channels\TelegramChannel;
use App\Notifications\CompanyRateExpired;
use App\Services\Pricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class CompanyRateTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        SiteSetting::current()->update(['usd_rate' => 12800]);
        SiteSetting::forgetCache();
    }

    private function offer(User $owner, Product $product, int $usd): CompanyProduct
    {
        $cp = CompanyProduct::create(['company_id' => $owner->company_id, 'product_id' => $product->id, 'is_available' => true]);
        $cp->prices()->create(['type' => 'retail', 'value' => $usd, 'currency' => 'usd']);

        return $cp;
    }

    private function save(User $owner, array $data)
    {
        return $this->actingAs($owner)->put(route('marketplace.rate.update'), $data + ['rate' => 12850, 'round_to' => 10000, 'correction' => '-1']);
    }

    public function test_own_rate_rounds_and_corrects_public_prices_until_it_expires(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $other = $this->makeOwnerWithCompany();
        $product = $this->makeProduct();
        $this->offer($owner, $product, 101);
        $this->offer($other, $product, 101);

        $this->save($owner, ['rate' => '12 850'])->assertSessionHasNoErrors();

        // 101 × 12 850 = 1 297 850 → 1 300 000 → 1 299 999; the other company stays on the platform rate.
        $prices = fn () => Pricing::offersFor($product)->pluck('price', 'company.id');
        $this->assertSame(1299999, $prices()[$owner->company_id]);
        $this->assertSame(1292800, $prices()[$other->company_id]);
        $this->assertSame(1292800, Pricing::summaries([$product->id])[$product->id]['from']);
        $this->actingAs($owner)->get(route('marketplace.assortiment.index'))->assertSee('1 299 999');

        $this->travel(Rate::VALID_DAYS)->days();
        $this->travel(1)->minutes();
        $this->assertSame(1292800, $prices()[$owner->company_id]);
    }

    public function test_from_price_uses_the_own_rate_and_vat_is_rounded_in(): void
    {
        $owner = $this->makeOwnerWithCompany(['vat_status' => 'payer']);
        $product = $this->makeProduct();
        $this->offer($owner, $product, 100);
        $this->save($owner, ['rate' => 12000, 'round_to' => 100000, 'correction' => '+1']);

        // 1 200 000 + 12% = 1 344 000 → 1 300 000 → 1 300 001
        $this->assertSame(1300001, Pricing::summaries([$product->id])[$product->id]['from']);
        $rate = $owner->company->fresh()->rate;
        $this->assertSame(100001, Pricing::publicPrice(1, 'usd', 'payer', $rate));   // never rounds to zero
        $this->assertSame(1344000, Pricing::publicPrice(1200000, 'uzs', 'payer', $rate)); // sum prices untouched
    }

    public function test_minimum_in_usd_respects_rounding(): void
    {
        $product = $this->makeProduct(['min_price' => 1300000]);

        foreach (Rate::ROUND_TO as $step) {
            foreach ([-9, 0, 9] as $correction) {
                $rate = new Rate(['rate' => 12850, 'round_to' => $step, 'correction' => $correction, 'expires_at' => now()->addDay()]);
                $min = Pricing::minimumAllowed($product, 'usd', 'payer', $rate);
                $this->assertGreaterThanOrEqual(1300000, Pricing::publicPrice($min, 'usd', 'payer', $rate));
                $this->assertLessThan(1300000, Pricing::publicPrice($min - 1, 'usd', 'payer', $rate));
            }
        }
    }

    public function test_bad_rules_and_rates_below_the_floor_are_refused(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $product = $this->makeProduct(['min_price' => 1280000, 'model_number' => 'XP-FLOOR']);
        $this->offer($owner, $product, 100);

        $this->save($owner, ['round_to' => 10, 'correction' => '-11'])->assertSessionHasErrors('correction');
        $this->save($owner, ['round_to' => 500])->assertSessionHasErrors('round_to');
        $this->save($owner, ['rate' => 0])->assertSessionHasErrors('rate');
        $this->save($owner, ['rate' => 12000])->assertSessionHasErrors('rate');
        $this->assertStringContainsString('XP-FLOOR', session('errors')->first('rate'));
        $this->assertDatabaseCount('rates', 0);

        $this->save($owner, ['rate' => 13000])->assertSessionHasNoErrors();
    }

    public function test_owner_is_told_once_per_period_when_the_rate_expires(): void
    {
        Notification::fake();
        $owner = $this->makeOwnerWithCompany();
        $owner->forceFill(['telegram_chat_id' => '777'])->save();
        $staff = $this->makeUser('user', $owner->company);
        $this->save($owner, []);

        $this->artisan('rates:notify-expired');
        Notification::assertNothingSent();

        $this->travel(73)->hours();
        $this->artisan('rates:notify-expired');
        $this->artisan('rates:notify-expired');
        Notification::assertSentToTimes($owner, CompanyRateExpired::class, 1);
        Notification::assertSentTo($owner, CompanyRateExpired::class, fn ($n, $channels) => $channels === [TelegramChannel::class]
            && str_contains($n->toTelegram($owner), '12 850') && str_contains($n->toTelegram($owner), '12 800'));
        Notification::assertNotSentTo($staff, CompanyRateExpired::class);

        // Saving again starts a new period with its own single reminder.
        $this->save($owner, []);
        $this->assertTrue($owner->company->fresh()->rate->isActive());
        $this->travel(73)->hours();
        $this->artisan('rates:notify-expired');
        Notification::assertSentToTimes($owner, CompanyRateExpired::class, 2);
    }

    public function test_header_shows_both_rates_and_only_the_owner_edits(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $staff = $this->makeUser('user', $owner->company);
        $this->save($owner, []);

        $this->actingAs($owner)->get(route('marketplace.dashboard'))->assertSee('12 800')->assertSee('12 850')->assertSee(route('marketplace.rate.edit'));
        $this->actingAs($staff)->get(route('marketplace.dashboard'))->assertSee('12 850')->assertDontSee(route('marketplace.rate.edit'));
        $this->get(route('marketplace.rate.edit'))->assertForbidden();
        $this->put(route('marketplace.rate.update'), [])->assertForbidden();

        $this->actingAs($owner)->delete(route('marketplace.rate.destroy'))->assertRedirect();
        $this->assertDatabaseCount('rates', 0);
    }
}
