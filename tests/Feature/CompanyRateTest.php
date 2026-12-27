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

    public function test_own_rate_sets_public_prices_and_they_stay_after_it_expires(): void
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
        $this->artisan('rates:notify-expired');
        $this->assertSame(1299999, $prices()[$owner->company_id]);

        // Neither a platform rate change nor a new item brings back another rate...
        SiteSetting::current()->update(['usd_rate' => 13000]);
        $this->assertSame(1299999, $prices()[$owner->company_id]);
        $this->assertSame(1313000, $prices()[$other->company_id]);
        $this->assertSame(1299999, $this->offer($owner, $this->makeProduct(), 101)->fresh()->showcase_price);

        // ...only the owner's update does.
        $this->save($owner, ['rate' => 13100]);
        $this->assertSame(1319999, $prices()[$owner->company_id]);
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

        // Expired and not renewed: shown empty in the cabinet, the last rate only in the notice.
        $this->travel(73)->hours();
        $this->actingAs($owner)->get(route('marketplace.dashboard'))->assertSee('12 800')->assertDontSee('12 850');
        $this->get(route('marketplace.rate.edit'))->assertSee('oxirgi kurs (12 850')->assertDontSee('value="12850"', false);

        $this->actingAs($owner)->delete(route('marketplace.rate.destroy'))->assertRedirect();
        $this->assertDatabaseCount('rates', 0);
    }

    public function test_showcase_price_is_stored_and_follows_every_change(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $company = $owner->company;
        $usd = $this->offer($owner, $this->makeProduct(), 100);
        $sum = CompanyProduct::create(['company_id' => $company->id, 'product_id' => $this->makeProduct()->id, 'is_available' => true]);
        $sum->prices()->create(['type' => 'retail', 'value' => 1000000, 'currency' => 'uzs']);
        $stored = fn () => [$usd->fresh()->showcase_price, $sum->fresh()->showcase_price];

        $this->assertSame([1280000, 1000000], $stored());

        $this->save($owner, []);                                                          // rate and rule
        $this->assertSame([1289999, 1000000], $stored());
        $this->save($owner, ['round_to' => 100000, 'correction' => '-111']);              // rule only
        $this->assertSame([1299889, 1000000], $stored());

        $this->put(route('marketplace.assortiment.update', $usd), [                       // price
            'price_retail' => 200, 'price_wholesale' => 150, 'currency' => 'usd', 'is_available' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertSame(2599889, $stored()[0]);

        SiteSetting::current()->update(['usd_rate' => 13000]);                            // own rate still wins
        $this->assertSame(2599889, $stored()[0]);
        $this->delete(route('marketplace.rate.destroy'));                                 // back to the platform rate
        $this->assertSame(2600000, $stored()[0]);
        SiteSetting::current()->update(['usd_rate' => 12000]);
        $this->assertSame([2400000, 1000000], $stored());

        $company->fresh()->update(['vat_status' => 'payer']);
        $this->assertSame([2688000, 1120000], $stored());
        $this->get(route('marketplace.assortiment.index'))->assertSee('2 688 000')->assertSee('1 120 000');
    }

    public function test_adding_a_dollar_item_sets_its_showcase_price(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $this->save($owner, []);

        $this->post(route('marketplace.assortiment.store'), [
            'subscription_accepted' => 1, 'product_id' => $this->makeProduct()->id,
            'price_retail' => 101, 'price_wholesale' => 90, 'currency' => 'usd',
        ])->assertSessionHasNoErrors();

        $this->assertSame(1299999, CompanyProduct::sole()->showcase_price);
    }

    public function test_preview_lists_dollar_items_with_old_and_new_prices_and_saves_nothing(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $product = $this->makeProduct(['model_number' => 'XP-USD', 'min_price' => 1200000]);
        $item = $this->offer($owner, $product, 100);
        $this->offer($this->makeOwnerWithCompany(), $product, 55);   // another company's item
        $sum = CompanyProduct::create(['company_id' => $owner->company_id, 'product_id' => $this->makeProduct()->id]);
        $sum->prices()->create(['type' => 'retail', 'value' => 1000000, 'currency' => 'uzs']);

        $this->actingAs($owner)->postJson(route('marketplace.rate.preview'), ['rate' => '12 850', 'round_to' => 10000, 'correction' => '-1'])
            ->assertOk()->assertExactJson(['items' => [['name' => 'XP-USD', 'model' => 'XP-USD', 'usd' => 100, 'old' => 1280000, 'new' => 1289999]]]);
        $this->assertDatabaseCount('rates', 0);
        $this->assertSame(1280000, $item->fresh()->showcase_price);

        $this->postJson(route('marketplace.rate.preview'), ['rate' => 11000, 'round_to' => 10])->assertStatus(422)->assertJsonValidationErrors('rate');

        // Confirmed: exactly the previewed price is stored; "remove" previews the way back.
        $this->save($owner, []);
        $this->assertSame(1289999, $item->fresh()->showcase_price);
        $this->postJson(route('marketplace.rate.preview'), ['remove' => 1])->assertJsonPath('items.0.old', 1289999)->assertJsonPath('items.0.new', 1280000);
        $this->assertDatabaseCount('rates', 1);

        $this->actingAs($this->makeUser('user', $owner->company))->postJson(route('marketplace.rate.preview'), ['remove' => 1])->assertForbidden();
    }
}
