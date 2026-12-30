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

    public function test_each_language_has_its_own_address(): void
    {
        $page = route('about');
        $canonical = fn (string $url) => '<link rel="canonical" href="'.$url.'">';

        $this->get('/about')->assertSee('<html lang="uz">', false)->assertSee($canonical($page), false)
            ->assertSee('hreflang="ru" href="'.$page.'?lang=ru"', false)->assertSee('hreflang="en" href="'.$page.'?lang=en"', false)
            ->assertSee('hreflang="uz" href="'.$page.'"', false)->assertSee('hreflang="x-default" href="'.$page.'"', false);
        $this->get('/about?lang=de')->assertSee('<html lang="uz">', false);
        $this->get('/about?lang[]=ru')->assertOk()->assertSee('<html lang="uz">', false);
        $this->get('/requests?lang=ru')->assertSee('<html lang="uz">', false)->assertDontSee('hreflang', false);

        // The guest stays in the language of the search result until they choose another one.
        $this->get('/about?lang=ru')->assertSee('<html lang="ru">', false)->assertSee($canonical($page.'?lang=ru'), false);
        $this->get('/about')->assertSee('<html lang="ru">', false)->assertSee($canonical($page.'?lang=ru'), false);
        foreach (['/about?lang=ru' => '/about', '/catalog?lang=ru&page=2' => '/catalog?page=2', '/catalog?sort=name&lang=ru' => '/catalog?sort=name', '/catalog?a=1&lang=ru&b=2' => '/catalog?a=1&b=2'] as $from => $to) {
            $this->get('/lang/en', ['Referer' => url($from)])->assertRedirect(url($to));
        }
        $this->get('/about')->assertSee('<html lang="en">', false);

        // A user's saved language stays.
        $user = $this->makeUser('client', null, ['lang' => 'uz']);
        $this->actingAs($user)->get('/about?lang=ru')->assertSee('<html lang="ru">', false);
        $this->get('/about')->assertSee('<html lang="uz">', false);
        $this->assertSame('uz', $user->fresh()->lang);

        $xml = $this->get('/sitemap.xml')->assertSee("<loc>{$page}</loc>", false)->assertSee("<loc>{$page}?lang=ru</loc>", false)->getContent();
        $this->assertNotFalse(simplexml_load_string($xml));
    }

    public function test_list_pages_keep_page_and_language(): void
    {
        foreach (range(1, 13) as $i) {
            $this->makeProduct();
        }

        $this->get('/catalog?page=2&lang=en&sort=name')->assertSee('<link rel="canonical" href="'.route('catalog').'?lang=en&amp;page=2">', false);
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
