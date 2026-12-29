<?php

namespace Tests\Feature;

use App\Models\CompanyProduct;
use App\Services\Chatbot\SiteBot;
use Database\Seeders\UiTranslationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class PageLanguagesTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    private const NOT_FOUND = ['uz' => 'Sahifa topilmadi', 'ru' => 'Страница не найдена', 'en' => 'Page not found'];

    private function loadUiTexts(): void
    {
        $this->seed(UiTranslationSeeder::class);
        foreach (\App\Models\UiTranslation::all()->groupBy('lang') as $lang => $rows) {
            app('translator')->addLines($rows->mapWithKeys(fn ($r) => ["{$r->group}.{$r->key}" => $r->value])->all(), $lang);
        }
    }

    public function test_not_found_page_speaks_the_visitors_language(): void
    {
        $this->loadUiTexts();

        foreach (self::NOT_FOUND as $lang => $text) {
            // An unknown address, and a known one with a missing record.
            foreach (['/no-such-page', '/a/b/c/d', '/partners/no-such-dealer'] as $url) {
                $this->withSession(['lang' => $lang])->get($url)->assertNotFound()->assertSee($text)->assertSee('<html lang="'.$lang.'"', false);
            }
        }

        $this->actingAs($this->makeUser('owner', $this->makeCompany(), ['lang' => 'ru']))->get('/no-such-page')->assertNotFound()->assertSee(self::NOT_FOUND['ru']);
    }

    public function test_search_descriptions_follow_the_language(): void
    {
        foreach (['ru', 'en'] as $lang) {
            foreach (['/' => null, '/catalog' => 'catalog', '/about' => 'about', '/contact' => 'contact'] as $url => $key) {
                $page = $this->withSession(['lang' => $lang])->get($url)->assertOk();
                $key && $page->assertSee(__("meta.{$key}", [], $lang));
                preg_match_all('~<meta [^>]*content="([^"]*)"|<script type="application/ld\+json">(.*?)</script>~s', $page->getContent(), $m);
                $this->assertDoesNotMatchRegularExpression('/Bosh sahifa|printerlar|distribyutor|sotib olish/u', implode(' ', [...$m[1], ...$m[2]]), "{$lang} {$url}");
            }
        }
    }

    public function test_telegram_catalog_opens_in_the_given_language(): void
    {
        $this->get('/telegram/app?lang=ru')->assertOk()->assertSee('Каталог Xprinter')->assertDontSee('Barchasi');
        $this->get('/telegram/app')->assertOk()->assertSee('Каталог Xprinter');          // kept for the next pages
        $this->get('/telegram/app?lang[]=x')->assertOk();
    }

    public function test_site_bot_answers_in_english(): void
    {
        $bot = app(SiteBot::class);

        $this->assertStringContainsString('within', __('meta.category', [], 'en'));
        $this->assertStringContainsString('up to 24 hours', $bot->answer('How long is delivery?', 'en'));
        $this->assertStringContainsString('production date', $bot->answer('What about warranty?', 'en'));
        $this->assertStringContainsString('Sign up', $bot->answer('How to become a dealer?', 'en'));
        $this->assertStringContainsString('24 soat', $bot->answer('Yetkazib berish qancha vaqt oladi?', 'uz'));
    }

    public function test_home_page_counts_real_models_and_offers(): void
    {
        $products = collect(range(1, 3))->map(fn ($i) => $this->makeProduct());
        $products[2]->update(['is_published' => false]);
        // Listed in a second category as well: still one model.
        $products[0]->categories()->attach(\App\Models\Category::create(['slug' => 'second'])->id);

        $seller = $this->makeCompany();
        $pending = $this->makeCompany(['status' => 'pending']);
        foreach ([[$seller, 0, true], [$seller, 1, true], [$seller, 2, true], [$pending, 0, true]] as [$company, $i, $on]) {
            CompanyProduct::create(['company_id' => $company->id, 'product_id' => $products[$i]->id, 'is_available' => $on]);
        }
        CompanyProduct::create(['company_id' => $this->makeCompany()->id, 'product_id' => $products[0]->id, 'is_available' => false]);
        Cache::flush();

        // The draft, the company under review and the item out of stock do not count.
        $this->get('/')->assertOk()->assertViewHas('modelsCount', 2)->assertViewHas('offersCount', 2)->assertSee(__('front.why_offers_title', [], 'uz'));
    }
}
