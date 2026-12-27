<?php

namespace Tests\Feature;

use App\Models\CompanyProduct;
use App\Models\Product;
use App\Models\SiteSetting;
use App\Services\Pricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class PublicPricesTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    private function offer(Product $product, array $company, int $value, string $currency = 'uzs', bool $available = true): CompanyProduct
    {
        $cp = CompanyProduct::create([
            'company_id' => $this->makeCompany($company)->id,
            'product_id' => $product->id,
            'is_available' => $available,
        ]);
        $cp->prices()->create(['type' => 'retail', 'value' => $value, 'currency' => $currency]);
        $cp->prices()->create(['type' => 'wholesale', 'value' => $value - 1, 'currency' => $currency]);

        return $cp;
    }

    private function setUsdRate(?int $rate): void
    {
        SiteSetting::current()->update(['usd_rate' => $rate]);
        SiteSetting::forgetCache();
    }

    public function test_public_price_adds_vat_for_payers_and_converts_usd(): void
    {
        $this->assertSame(1000000, Pricing::publicPrice(1000000, 'uzs', 'non_payer'));
        $this->assertSame(1120000, Pricing::publicPrice(1000000, 'uzs', 'payer'));
        $this->assertNull(Pricing::publicPrice(100, 'usd', 'non_payer'));

        $this->setUsdRate(12800);
        $this->assertSame(1280000, Pricing::publicPrice(100, 'usd', 'non_payer'));
    }

    public function test_product_page_lists_dealer_prices_cheapest_in_stock_first(): void
    {
        $product = $this->makeProduct();
        $this->offer($product, ['brand' => 'Expensive'], 1500000);
        $this->offer($product, ['brand' => 'Cheap'], 1200000);
        $this->offer($product, ['brand' => 'Gone'], 900000, available: false);
        $this->offer($product, ['brand' => 'Pending', 'status' => 'pending'], 800000);

        $offers = Pricing::offersFor($product);
        $this->assertSame(['Cheap', 'Expensive', 'Gone'], $offers->map(fn ($o) => $o['company']->brand)->all());

        $this->get(route('products.show', [$product->category->slug, $product->slug]))
            ->assertOk()
            ->assertSeeInOrder(['Cheap', '1 200 000', 'Expensive', '1 500 000'])
            ->assertDontSee('Pending')
            ->assertSee('"lowPrice": 1200000', false);
    }

    public function test_catalog_card_shows_from_price_and_dealer_count(): void
    {
        $product = $this->makeProduct();
        $this->offer($product, ['vat_status' => 'payer'], 1000000);   // buyer sees 1 120 000
        $this->offer($product, [], 1150000);
        $this->offer($product, [], 500000, available: false);         // out of stock: ignored

        $this->assertSame(['from' => 1120000, 'dealers' => 2], Pricing::summaries([$product->id])[$product->id]);

        $this->get(route('catalog'))->assertOk()->assertSee('1 120 000');
    }

    public function test_dealer_cannot_save_retail_price_below_floor(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $product = $this->makeProduct(['min_price' => 1000000]);

        $this->actingAs($owner)->post(route('marketplace.assortiment.store'), [
            'subscription_accepted' => 1,   // first product: dealer accepts the subscription terms
            'product_id' => $product->id, 'price_retail' => 999999, 'price_wholesale' => 900000, 'currency' => 'uzs',
        ])->assertSessionHasErrors('price_retail');
        $this->assertDatabaseCount('company_products', 0);

        $this->actingAs($owner)->post(route('marketplace.assortiment.store'), [
            'subscription_accepted' => 1,   // first product: dealer accepts the subscription terms
            'product_id' => $product->id, 'price_retail' => 1000000, 'price_wholesale' => 900000, 'currency' => 'uzs',
        ])->assertRedirect(route('marketplace.assortiment.index'));
    }

    public function test_floor_for_vat_payer_is_checked_on_the_vat_inclusive_price(): void
    {
        $owner = $this->makeOwnerWithCompany(['vat_status' => 'payer']);
        $product = $this->makeProduct(['min_price' => 1120000]);

        // 1 000 000 net + 12% VAT = 1 120 000 for the buyer: allowed.
        $this->assertSame(1000000, Pricing::minimumAllowed($product, 'uzs', 'payer'));
        $this->actingAs($owner)->post(route('marketplace.assortiment.store'), [
            'subscription_accepted' => 1,   // first product: dealer accepts the subscription terms
            'product_id' => $product->id, 'price_retail' => 1000000, 'price_wholesale' => 900000, 'currency' => 'uzs',
        ])->assertSessionHasNoErrors();
    }

    public function test_price_form_shows_the_minimum_and_accepts_round_prices(): void
    {
        $owner = $this->makeOwnerWithCompany(['vat_status' => 'payer']);
        $product = $this->makeProduct(['min_price' => 1120000]);
        $cp = CompanyProduct::create(['company_id' => $owner->company_id, 'product_id' => $product->id]);

        $this->assertSame(1000000, Pricing::floors($product, 'payer')['uzs']);
        $this->actingAs($owner)->get(route('marketplace.assortiment.edit', $cp))->assertOk()
            ->assertSee('showPriceFloor({"uzs":1000000', false)
            ->assertDontSee('step="1000"', false);   // with min="1" browsers would reject 1 250 000
    }

    public function test_floor_update_is_blocked_too(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $product = $this->makeProduct(['min_price' => 1000000]);
        $cp = CompanyProduct::create(['company_id' => $owner->company_id, 'product_id' => $product->id]);
        $cp->prices()->create(['type' => 'retail', 'value' => 1100000, 'currency' => 'uzs']);

        $this->actingAs($owner)->put(route('marketplace.assortiment.update', $cp), [
            'price_retail' => 500000, 'price_wholesale' => 400000, 'currency' => 'uzs', 'is_available' => 1,
        ])->assertSessionHasErrors('price_retail');
        $this->assertSame(1100000, $cp->retailPrice()->value);
    }

    public function test_admin_report_lists_existing_violations(): void
    {
        $product = $this->makeProduct(['min_price' => 1000000]);
        $this->offer($product, ['brand' => 'Dumper'], 800000);
        $this->offer($product, ['brand' => 'Honest'], 1000000);

        $this->actingAs($this->makeAdmin())
            ->withSession(['2fa_passed' => true])
            ->get(route('admin.price-floor.index'))
            ->assertOk()
            ->assertSee('Dumper')
            ->assertSee('−20%', false)
            ->assertDontSee('Honest');
    }

    public function test_vat_sign_is_shown_only_for_companies_confirmed_by_an_admin(): void
    {
        $product = $this->makeProduct();
        $item = $this->offer($product, ['vat_claimed' => 'payer', 'vat_requested_at' => now()], 1000000);
        $url = route('products.show', [$product->category->slug, $product->slug]);

        // Claimed by the owner but not confirmed: price without VAT and no VAT sign at all.
        $this->get($url)->assertOk()->assertSee('1 000 000')->assertDontSee('offers-vat', false);

        $item->company->update(['vat_status' => 'payer']);
        $this->get($url)->assertOk()->assertSee('1 120 000')->assertSee('offers-vat', false);
    }

    public function test_nothing_says_that_a_company_is_without_vat(): void
    {
        $item = $this->offer($this->makeProduct(), [], 1000000);
        $company = $item->company;
        $owner = \App\Models\User::factory()->create(['role' => 'owner', 'company_id' => $company->id, 'lang' => 'uz']);
        $admin = \App\Models\User::factory()->create(['role' => 'admin']);

        $pages = [
            [$owner, route('marketplace.dashboard')], [$owner, route('marketplace.company.show')],
            [$admin, route('admin.companies.show', $company)], [$admin, route('admin.companies.edit', $company)],
        ];
        foreach ($pages as [$user, $url]) {
            $this->actingAs($user)->get($url)->assertOk()->assertDontSee("lovchi emas")->assertDontSee('QQSsiz');
        }

        // The admin's checkbox: ticked = payer, empty = the hidden value.
        $form = $company->only(['name', 'status', 'manufacturer_status']);
        $this->actingAs($admin)->put(route('admin.companies.update', $company), $form + ['vat_status' => 'payer'])->assertSessionHasNoErrors();
        $this->assertSame('payer', $company->fresh()->vat_status);
        $this->put(route('admin.companies.update', $company), $form + ['vat_status' => 'non_payer'])->assertSessionHasNoErrors();
        $this->assertSame('non_payer', $company->fresh()->vat_status);
    }
}
