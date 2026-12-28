<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CompanyProduct;
use App\Models\Price;
use App\Models\Product;
use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    private function sell(Product $product, int $price, array $company = []): CompanyProduct
    {
        $listing = CompanyProduct::create(['company_id' => $this->makeCompany(['trial_started_at' => now(), ...$company])->id, 'product_id' => $product->id, 'is_available' => true]);
        Price::create(['company_product_id' => $listing->id, 'type' => 'retail', 'value' => $price, 'currency' => 'uzs']);

        return $listing->fresh();
    }

    private function products(int $count): \Illuminate\Support\Collection
    {
        $first = $this->makeProduct();

        return collect(range(1, $count))->map(function ($n) use ($first) {
            $product = $first->replicate()->fill(['slug' => "model-{$n}", 'model_number' => "XP-MODEL{$n}"]);
            $product->created_at = now()->addMinutes($n);
            $product->save();

            return $product;
        });
    }

    public function test_catalog_shows_models_on_sale_first(): void
    {
        $products = $this->products(3);
        $this->sell($products[0], 500000);

        $this->get(route('catalog'))->assertOk()->assertSeeInOrder(['XP-MODEL1', "500 000 so'mdan", 'XP-MODEL3']);
        $this->get(route('catalog', ['sort' => 'newest']))->assertSeeInOrder(['XP-MODEL3', 'XP-MODEL1']);
    }

    public function test_home_says_on_sale_only_when_dealers_have_the_models(): void
    {
        $products = $this->products(4);
        $this->get(route('home'))->assertOk()->assertSee(__('front.new_title'))->assertDontSee(__('front.selling_title'));

        $products->take(3)->each(fn ($p, $i) => $this->sell($p, 100000 * ($i + 1)));
        cache()->forget('home.featured');
        $this->get(route('home'))->assertSee(__('front.selling_title'))->assertSee("200 000 so'mdan")->assertDontSee('/model-4"', false);   // its name is still in the service form
    }

    public function test_dealer_terms_follow_the_price_set_by_the_admin(): void
    {
        SiteSetting::current()->update(['subscription_price' => 640000]);
        cache()->flush();

        $this->get(route('partners.join'))->assertOk()->assertSee('Birinchi 3 oy bepul')->assertSee('640 000')->assertSee(route('register'));
    }

    public function test_seller_texts_live_on_their_own_page_not_on_buyers_pages(): void
    {
        $product = $this->makeProduct();
        $this->sell($product, 100000, ['slug' => 'shop']);
        $pages = [route('home'), route('catalog'), route('products.show', [$product->category->slug, $product->slug]), route('partners.show', 'shop')];

        foreach ($pages as $url) {
            $this->get($url)->assertOk()->assertSee(route('partners.join'))->assertDontSee(route('register'))
                ->assertDontSee('Birinchi 3 oy bepul')->assertDontSee(__('join.band_title'));
        }
        $this->get(route('partners.index'))->assertSee(route('partners.join'));
    }

    public function test_seller_page_works_in_every_language_and_for_a_signed_in_owner(): void
    {
        foreach (['uz', 'ru', 'en'] as $lang) {
            $html = $this->withSession(['lang' => $lang])->get(route('partners.join'))->assertOk()->assertSee('FAQPage', false)->getContent();
            $this->assertDoesNotMatchRegularExpression('/\b(join|front|services)\.[a-z]+|:months|:price/', strip_tags(\Illuminate\Support\Str::between($html, '<main', '</main>')), $lang);
        }
        $this->actingAs($this->makeOwnerWithCompany())->get(route('partners.join'))->assertOk()->assertDontSee(route('register'));
    }

    public function test_company_page_shows_its_own_prices_and_vat_only_for_payers(): void
    {
        $product = $this->makeProduct();
        $payer = $this->sell($product, 100000, ['vat_status' => 'payer', 'slug' => 'payer']);
        $other = $this->sell($product, 100000, ['slug' => 'other']);
        $price = fn ($listing) => \App\Services\Pricing::format($listing->showcase_price)." so'm";

        $this->get(route('partners.show', 'payer'))->assertOk()->assertSee($price($payer))->assertSee(__('offers.with_vat'));
        $this->get(route('partners.show', 'other'))->assertOk()->assertSee($price($other))->assertDontSee(__('offers.with_vat'));
    }

    public function test_empty_parts_section_offers_a_request_and_stays_out_of_search_engines(): void
    {
        $parts = Category::firstOrCreate(['slug' => 'spare-parts']);
        cache()->flush();
        $url = route('catalog.category', $parts->slug);

        $this->get($url)->assertOk()->assertSee(__('front.parts_empty_title'))->assertSee('noindex', false);
        $this->get(route('sitemap'))->assertOk()->assertDontSee($url);
    }

    public function test_site_says_factory_warranty_and_never_a_number_of_months(): void
    {
        $this->seed([\Database\Seeders\UiTranslationSeeder::class, \Database\Seeders\KbSeeder::class]);
        cache()->flush();
        $product = $this->makeProduct();
        $pages = [route('home'), route('catalog'), route('catalog.category', $product->category->slug), route('products.show', [$product->category->slug, $product->slug]),
            route('about'), route('support.index'), route('support.service'), route('login'), route('support.show', 'warranty-and-service-how-it-works')];

        foreach (['uz', 'ru', 'en'] as $lang) {
            foreach ($pages as $url) {
                $html = $this->withSession(['lang' => $lang])->get($url)->assertOk()->getContent();
                $this->assertDoesNotMatchRegularExpression('/\b12[\s-]?(oy|мес|mo)/iu', html_entity_decode($html), "{$lang} {$url}");
            }
        }
    }
}
