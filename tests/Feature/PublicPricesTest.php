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

    public function test_offer_table_has_what_sorting_by_price_and_place_needs(): void
    {
        $product = $this->makeProduct();
        $url = route('products.show', [$product->category->slug, $product->slug]);
        $near = $this->offer($product, ['brand' => 'Near', 'vat_status' => 'payer'], 1000000);
        $near->company->addresses()->create(['name' => 'Ofis', 'city_id' => $this->makeCity()->id, 'location' => '41.311158, 69.279737']);
        $this->get($url)->assertOk()->assertDontSee('id="offers-sort"', false);   // one offer: nothing to sort

        $this->offer($product, ['brand' => 'Plain'], 900000);
        $html = $this->get($url)->assertOk()->assertSee('id="offers-sort"', false)
            ->assertSee('data-price="1120000"', false)->assertSee('data-points="[[41.311158,69.279737]]"', false)->assertSee('data-points="[]"', false)
            ->assertSeeInOrder([__('front.col_company', [], 'uz'), __('front.col_location', [], 'uz'), __('front.col_options', [], 'uz'), 'Near', 'Plain'])->getContent();
        $this->assertSame(1, substr_count($html, 'class="offers-vat'));   // only the VAT payer has the tag
    }

    public function test_offers_come_by_region_then_city_then_price(): void
    {
        $product = $this->makeProduct();
        $region = \App\Models\Region::create(['country_id' => $this->makeCity()->region->country_id]);
        $region->translations()->create(['lang' => 'uz', 'name' => 'Andijon viloyati']);
        $city = function (string $name) use ($region) {
            $city = \App\Models\City::create(['region_id' => $region->id]);
            $city->translations()->create(['lang' => 'uz', 'name' => $name]);

            return $city;
        };
        $asaka = $city('Asaka');
        $xonobod = $city('Xonobod');
        foreach ([['No address', null, 100], ['Xonobod shop', $xonobod, 200], ['Asaka dear', $asaka, 900], ['Asaka cheap', $asaka, 500]] as [$brand, $place, $price]) {
            $item = $this->offer($product, ['brand' => $brand], $price);
            $place && $item->company->addresses()->create(['name' => 'Ofis', 'city_id' => $place->id]);
        }

        $offers = $this->get(route('products.show', [$product->category->slug, $product->slug]))->assertOk()
            ->assertSee('Andijon viloyati, Asaka')->viewData('offers');
        $this->assertSame(['Asaka cheap', 'Asaka dear', 'Xonobod shop', 'No address'], $offers->map(fn ($o) => $o['company']->brand)->all());
    }

    public function test_catalog_sorts_by_price_with_unpriced_models_last(): void
    {
        $none = $this->makeProduct(['model_number' => 'XP-NONE']);
        $high = $this->makeProduct(['model_number' => 'XP-HIGH']);
        $low = $this->makeProduct(['model_number' => 'XP-LOW']);
        $this->offer($high, [], 900000);
        $this->offer($low, [], 500000);
        $this->offer($none, ['status' => 'pending'], 100000);   // not public: does not count

        $ids = $this->get('/catalog?sort=price')->assertOk()->viewData('products')->pluck('id')->all();
        $this->assertSame([$low->id, $high->id, $none->id], $ids);
        $this->get(route('catalog.category', ['slug' => $low->category->slug, 'sort' => 'price']))->assertOk();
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

    public function test_dealer_sets_any_price_and_only_the_admin_sees_the_minimum(): void
    {
        $owner = $this->makeOwnerWithCompany(['brand' => 'Dumper']);
        $product = $this->makeProduct(['min_price' => 1234567]);
        $form = ['price_retail' => 999999, 'price_wholesale' => 900000, 'currency' => 'uzs', 'is_available' => 1];
        $this->actingAs($owner);

        $this->get(route('marketplace.assortiment.create'))->assertOk()->assertDontSee('1234567')->assertDontSee('1 234 567');
        $this->post(route('marketplace.assortiment.store'), $form + ['subscription_accepted' => 1, 'product_id' => $product->id])->assertSessionHasNoErrors();
        $item = $owner->company->companyProducts()->sole();
        $this->put(route('marketplace.assortiment.update', $item), ['price_retail' => 500000] + $form)->assertSessionHasNoErrors();
        $this->assertSame(500000, $item->fresh()->showcase_price);
        $this->get(route('marketplace.assortiment.edit', $item))->assertOk()->assertDontSee('1234567')->assertDontSee('1 234 567')
            ->assertDontSee('step="1000"', false);   // with min="1" browsers would reject 1 250 000

        $this->get(route('admin.price-floor.index'))->assertForbidden();
        $this->actingAs($this->makeAdmin())->withSession(['2fa_passed' => true])->get(route('admin.price-floor.index'))->assertOk()
            ->assertSee('Dumper')->assertSee('500 000')->assertSee('1 234 567');
    }

    public function test_report_compares_the_price_with_vat(): void
    {
        $product = $this->makeProduct(['min_price' => 1120000]);
        $this->offer($product, ['brand' => 'Exact', 'vat_status' => 'payer'], 1000000);   // 1 120 000 for the buyer
        $this->offer($product, ['brand' => 'Lower', 'vat_status' => 'payer'], 999000);

        $this->actingAs($this->makeAdmin())->withSession(['2fa_passed' => true])->get(route('admin.price-floor.index'))->assertOk()
            ->assertSee('Lower')->assertDontSee('Exact');
    }

    public function test_admin_report_lists_offers_below_the_minimum(): void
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
