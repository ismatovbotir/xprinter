<?php

namespace Tests\Feature;

use App\Models\CompanyProduct;
use App\Models\KbArticle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    private function schemas(string $html): array
    {
        preg_match_all('~<script type="application/ld\+json">(.*?)</script>~s', $html, $m);

        return collect($m[1])->map(function ($json) {
            $data = json_decode($json, true);
            $this->assertIsArray($data, $json);

            return $data;
        })->keyBy('@type')->all();
    }

    public function test_product_result_shows_price_and_sellers(): void
    {
        $product = $this->makeProduct();
        $url = route('products.show', [$product->category->slug, $product->slug]);

        // Nobody sells it: no price in the title and no empty offer.
        $html = $this->get($url)->assertOk()->getContent();
        $this->assertArrayNotHasKey('offers', $this->schemas($html)['Product']);
        $this->assertStringNotContainsString("so&#039;mdan", $html);

        $company = $this->makeCompany(['trial_started_at' => now()]);
        $item = CompanyProduct::create(['company_id' => $company->id, 'product_id' => $product->id, 'is_available' => true]);
        $item->prices()->create(['type' => 'retail', 'value' => 1250000, 'currency' => 'uzs']);

        $html = $this->get($url)->assertOk()->getContent();
        $schemas = $this->schemas($html);
        $this->assertStringContainsString("<title>{$product->model_number}: narxi 1 250 000 so&#039;mdan", $html);
        $this->assertStringContainsString('max-image-preview:large', $html);
        $this->assertSame(1250000, $schemas['Product']['offers']['lowPrice']);
        $this->assertSame($company->displayName(), $schemas['Product']['offers']['offers'][0]['seller']['name']);
        $this->assertArrayHasKey('LocalBusiness', $schemas);
    }

    public function test_every_page_of_a_list_has_its_own_address(): void
    {
        foreach (range(1, 13) as $i) {
            $this->makeProduct();
        }

        $this->get('/catalog?page=2&sort=name')->assertOk()->assertSee('<link rel="canonical" href="'.route('catalog').'?page=2">', false);
        $this->get('/catalog?sort=name')->assertOk()->assertSee('<link rel="canonical" href="'.route('catalog').'">', false);
        $this->get('/catalog?page[]=2')->assertOk();
    }

    public function test_sitemap_and_ai_guide_list_the_content(): void
    {
        $product = $this->makeProduct();
        $draft = $this->makeProduct(['is_published' => false]);
        $article = KbArticle::create(['slug' => 'paper-jam', 'type' => 'troubleshooting', 'is_published' => true]);
        $article->translations()->create(['lang' => 'en', 'title' => 'Paper jam', 'body' => 'Open the lid']);

        $this->get('/sitemap.xml')->assertOk()->assertSee(route('support.show', 'paper-jam'));
        $this->get('/llms.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=utf-8')
            ->assertSee("[{$product->model_number}]", false)->assertSee('[Paper jam]', false)->assertDontSee("[{$draft->model_number}]", false);
    }

    public function test_the_default_share_picture_exists(): void
    {
        $this->assertSame([1200, 630], array_slice(getimagesize(public_path('images/og-default.jpg')), 0, 2));
    }
}
