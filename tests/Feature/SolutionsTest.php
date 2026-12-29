<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Parameter;
use App\Models\Product;
use App\Support\Solutions;
use Database\Seeders\FactoryParameterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class SolutionsTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    public function test_pages_exist_in_three_languages_even_without_models(): void
    {
        foreach (['uz', 'ru', 'en'] as $lang) {
            $items = __('solutions.items', [], $lang);
            $this->assertSame(array_keys(Solutions::ALL), array_keys($items));
            $this->withSession(['lang' => $lang])->get('/solutions')->assertOk()->assertSee(__('solutions.title', [], $lang));
            foreach ($items as $key => $item) {
                $this->assertCount(count(Solutions::ALL[$key]['sections']), $item['tasks']);
                $this->withSession(['lang' => $lang])->get("/solutions/{$key}")->assertOk()->assertSee($item['title'])
                    ->assertSee($item['tips'][2])->assertSee(__('solutions.empty', [], $lang))->assertSee('noindex, follow');
            }
        }
        $this->get('/solutions/nothing')->assertNotFound();
        $this->get('/')->assertOk()->assertSee(route('solutions.show', 'warehouse'))->assertSee(route('solutions.index'));
    }

    public function test_models_come_from_the_industry_parameter(): void
    {
        $labels = Category::create(['slug' => 'label-printers']);
        $industrial = Category::create(['slug' => 'label-industrial', 'parent_id' => $labels->id]);
        $receipts = Category::create(['slug' => 'receipt-printers']);
        $make = fn (Category $c, string $model, bool $published = true) => Product::create(['is_published' => $published, 'category_id' => $c->id, 'slug' => strtolower($model), 'model_number' => $model]);
        foreach (range(1, 8) as $i) {
            $make($industrial, "XP-G{$i}");
        }
        $make($receipts, 'XP-Q890K');
        $make($industrial, 'XP-DRAFT', false);
        $this->seed(FactoryParameterSeeder::class);

        $this->assertEqualsCanonicalizing(array_keys(Solutions::ALL), array_keys(Solutions::valueIds()));

        $value = Solutions::valueIds()['warehouse'];
        $page = $this->get('/solutions/warehouse')->assertOk()->assertDontSee('noindex, follow')->assertDontSee('XP-Q890K')->assertDontSee('XP-DRAFT')
            ->assertSee('has%5B0%5D=v'.$value, false);
        $this->assertSame(['total' => 8, 'cards' => 6], ['total' => $page->viewData('groups')['label-printers']['total'], 'cards' => $page->viewData('groups')['label-printers']['models']->count()]);
        $this->assertSame(8, $this->get(route('catalog.category', ['slug' => 'label-printers', 'has' => ["v{$value}"]]))->viewData('products')->total());
        $this->get('/solutions/shop')->assertOk()->assertSee('XP-Q890K')->assertDontSee('XP-G1');

        // Only pages with models are for search engines.
        $this->get('/sitemap.xml')->assertSee('/solutions/warehouse<', false)->assertDontSee('/solutions/courier<', false);
        $this->get('/llms.txt')->assertSee('/solutions/courier');

        // The admin renames a value: the page keeps it.
        $industry = Parameter::whereHas('translations', fn ($q) => $q->where('name', 'Industry'))->sole();
        $this->actingAs($this->makeAdmin())->put(route('admin.parameters.values.update', [$industry, $value]), ['name_uz' => 'Omborlar', 'name_ru' => 'Склад', 'name_en' => 'Depot'])->assertSessionHasNoErrors();
        $this->get('/solutions/warehouse')->assertSee('XP-G1');
    }
}
