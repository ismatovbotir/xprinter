<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Parameter;
use App\Models\Product;
use App\Services\ProductCompare;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class CompareTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    private Category $label;

    private Category $three;

    private Category $four;

    protected function setUp(): void
    {
        parent::setUp();
        $this->label = $this->category('label-printers', 'Etiketka printerlari');
        $this->three = $this->category('label-3inch', '3 dyuym', $this->label);
        $this->four = $this->category('label-4inch', '4 dyuym', $this->label);
    }

    private function category(string $slug, string $name, ?Category $parent = null): Category
    {
        $category = Category::create(['slug' => $slug, 'parent_id' => $parent?->id]);
        $category->translations()->create(['lang' => 'uz', 'name' => $name]);

        return $category;
    }

    private function parameter(string $name, array $values, bool $tag = false): Parameter
    {
        $parameter = Parameter::create(['type' => 'string', 'is_tag' => $tag]);
        $parameter->translations()->create(['lang' => 'uz', 'name' => $name]);
        foreach ($values as $value) {
            $parameter->values()->create([])->translations()->create(['lang' => 'uz', 'name' => $value]);
        }
        $this->three->parameters()->attach($parameter->id, ['sort_order' => 1]);
        $this->four->parameters()->attach($parameter->id, ['sort_order' => 1]);

        return $parameter->load('values');
    }

    private function printer(string $slug, Category $category, array $attrs = []): Product
    {
        return $this->makeProduct($attrs + ['slug' => $slug, 'model_number' => strtoupper($slug), 'category_id' => $category->id]);
    }

    public function test_models_are_grouped_by_main_category_and_limited(): void
    {
        foreach (['a1', 'a2', 'a3'] as $slug) {
            $this->printer($slug, $this->three);
        }
        $this->printer('b1', $this->four);
        $this->printer('b2', $this->four);
        $this->printer('c1', $this->category('receipt-printers', 'Chek printerlari'));
        $this->printer('draft', $this->four, ['is_published' => false]);
        $this->printer('part', $this->category('spare-parts', 'Ehtiyot qismlar'));

        $groups = ProductCompare::groups(['b1', 'a1', 'c1', 'draft', 'part', 'nothing', 'a2', 'a3', 'b2']);
        $this->assertSame(['label-printers', 'receipt-printers'], $groups->keys()->all());
        $this->assertSame(['b1', 'a1', 'a2', 'a3'], $groups['label-printers']['products']->pluck('slug')->all());

        $this->get('/compare?m=c1,b1,a1,draft')->assertOk()->assertSee('Etiketka printerlari (2)')->assertSee('Chek printerlari (1)')
            ->assertSee('data-gone="draft"', false)->assertSee('noindex, follow')->assertDontSee('DRAFT');
        $this->get('/compare?m=c1,b1&g=receipt-printers')->assertSee('yana bitta model');
        foreach (['/compare', '/compare?m[]=1', '/compare?m=%00,<b>&g[]=x', '/compare?m=nothing'] as $url) {
            $this->get($url)->assertOk()->assertSee('tanlanmagan');
        }
    }

    public function test_rows_show_what_differs_and_join_factory_names(): void
    {
        $width = $this->parameter('Kenglik', ['80 mm', '108 mm']);
        $dpi = $this->parameter('Aniqlik', ['203']);
        $speed = $this->parameter('Tezlik', ['152 mm/s']);
        $a = $this->printer('a1', $this->three, ['specs' => ['Dimension' => '1*2*3', 'Weight' => '1.5 Kg', 'Resolution' => '203 DPI', 'Rotation' => '90', 'Max. print speed' => 'x']]);
        $b = $this->printer('b1', $this->four, ['specs' => ['Dimensions' => '4*5*6', 'Weight' => '1.5kg.', 'Resolution' => '300 DPI', 'Max.print speed' => 'y']]);
        $a->parameterValues()->attach([$width->values[0]->id, $dpi->values[0]->id, $speed->values[0]->id]);
        $b->parameterValues()->attach([$width->values[1]->id, $dpi->values[0]->id]);

        foreach (['uz', 'ru', 'en'] as $lang) {
            app()->setLocale($lang);
            $sections = ProductCompare::sections(ProductCompare::groups(['a1', 'b1'])['label-printers']['products']);
            $main = collect($sections[0]['rows'])->keyBy('name');
            $this->assertSame(['80 mm', '108 mm'], $main['Kenglik']['values']);
            $this->assertTrue($main['Kenglik']['differs']);
            $this->assertTrue($main['Aniqlik']['same']);
            $this->assertSame(['152 mm/s', null], $main['Tezlik']['values']);
            $this->assertFalse($main['Tezlik']['differs'] || $main['Tezlik']['same']);

            $factory = collect($sections)->skip(1)->flatMap(fn ($s) => $s['rows'])->values();
            $this->assertCount(2, $factory, $lang);   // size and weight: no doubles of parameters, nothing only one model has
            $this->assertEqualsCanonicalizing([[true, false], [false, true]], $factory->map(fn ($r) => [$r['differs'], $r['same']])->all());
        }
    }

    public function test_buttons_are_on_printers_only_and_pairs_are_counted(): void
    {
        $a = $this->printer('a1', $this->three);
        $this->printer('b1', $this->four);
        $parts = $this->category('spare-parts', 'Ehtiyot qismlar');
        $part = $this->printer('head', $parts);

        $this->get(route('catalog'))->assertSee('data-compare="a1"', false)->assertDontSee('data-compare="head"', false);
        $this->get(route('products.show', [$this->three->slug, $a->slug]))->assertSee('data-compare="a1" data-group="label-printers"', false);
        $this->get(route('products.show', [$parts->slug, $part->slug]))->assertDontSee('data-compare="head"', false);

        $browser = ['User-Agent' => 'Mozilla/5.0 (Windows NT 10.0) Chrome/130'];
        $this->withHeaders($browser)->get('/compare?m=b1,a1');
        $this->withHeaders($browser)->get('/compare?m=a1,b1');
        $this->assertDatabaseHas('daily_stats', ['metric' => 'compare', 'subject' => 'A1 + B1', 'total' => 1]);
    }

    public function test_admin_finds_printers_with_missing_specs(): void
    {
        $width = $this->parameter('Kenglik', ['80 mm']);
        $this->parameter('Rang', ['Oq'], tag: true);
        $this->printer('full', $this->three)->parameterValues()->attach($width->values[0]->id);
        $this->printer('gap', $this->three);

        $this->actingAs($this->makeAdmin())->get(route('admin.products.index', ['status' => 'missing']))->assertOk()
            ->assertSee('GAP')->assertSee("Yo'q: Kenglik", false)->assertDontSee('FULL');
    }
}
