<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustHosts;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class ProductSearchTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    private function model(string $number, string $category, array $names, bool $published = true): Product
    {
        $cat = Category::firstOrCreate(['slug' => $category]);
        $product = $this->makeProduct(['category_id' => $cat->id, 'model_number' => $number, 'slug' => \Illuminate\Support\Str::slug($number), 'is_published' => $published]);
        $product->translations()->delete();
        foreach ($names as $lang => $name) {
            $product->translations()->create(['lang' => $lang, 'name' => "{$name} {$number}"]);
        }

        return $product;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $label = ['uz' => 'Etiketka printeri', 'ru' => 'Принтер этикеток', 'en' => 'Label Printer'];
        $receipt = ['uz' => 'Chek printeri', 'ru' => 'Принтер чеков', 'en' => 'Receipt Printer'];
        $this->model('XP-365B', 'label-printers', $label);
        $this->model('XP-Q890K', 'receipt-printers', $receipt);
        $this->model('XP-V320N / XP-V330N', 'receipt-printers', $receipt);
        $this->model('XP-365X', 'label-printers', $label, published: false);
    }

    /** @return array<int, string> */
    private function found(string $term): array
    {
        return Product::published()->search($term)->orderBy('model_number')->pluck('model_number')->all();
    }

    public function test_a_model_is_found_however_it_is_typed(): void
    {
        foreach (['XP-365B', 'XP365B', 'xp 365', 'xprinter xp-365b', 'Xprinter 365', '365 b', 'ХР-365В', 'xp-365b label', 'этикетка 365b'] as $term) {
            $this->assertSame(['XP-365B'], $this->found($term), $term);
        }
        $this->assertSame(['XP-V320N / XP-V330N'], $this->found('v330n'));
    }

    public function test_words_match_in_any_language_and_ending(): void
    {
        $receipt = ['XP-Q890K', 'XP-V320N / XP-V330N'];
        foreach (['чековый принтер', 'Принтер чеков', 'chek printer', 'receipt printers', 'термопринтер чеков', 'купить чековый принтер xprinter'] as $term) {
            $this->assertSame($receipt, $this->found($term), $term);
        }
        $this->assertCount(3, $this->found('xprinter'));
        $this->assertCount(3, $this->found('термопринтер'));
    }

    public function test_unknown_words_find_nothing_and_drafts_stay_hidden(): void
    {
        foreach (['XP-9999', 'холодильник', '---', 'xp-365x'] as $term) {
            $this->assertSame([], $this->found($term), $term);
        }
        $this->get('/catalog?search=XP365B')->assertOk()->assertSee('XP-365B')->assertDontSee('XP-Q890K');
        $this->get('/catalog/label-printers?search=чековый')->assertOk()->assertDontSee('XP-Q890K');
        $this->actingAs($this->makeAdmin())->get('/admin/products?search=xp365')->assertOk()->assertSee('XP-365X')->assertDontSee('XP-Q890K');
        $this->get('/admin/products?search[]=a')->assertOk();
    }

    public function test_only_own_addresses_are_trusted(): void
    {
        config(['app.url' => 'https://xprinter.uz']);
        $trusted = fn (string $host) => collect(app(TrustHosts::class)->hosts())->contains(fn ($p) => (bool) preg_match('{'.$p.'}i', $host));

        $this->assertTrue($trusted('xprinter.uz'));
        $this->assertTrue($trusted('www.xprinter.uz'));
        $this->assertFalse($trusted('evil.com'));
        $this->assertFalse($trusted('xprinter.uz.evil.com'));
        $this->assertFalse($trusted('xprinterxuz'));

        // Even with a wrong APP_URL the real site keeps answering.
        config(['app.url' => 'http://localhost']);
        $this->assertTrue($trusted('xprinter.uz'));
    }
}
