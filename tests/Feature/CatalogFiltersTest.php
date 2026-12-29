<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Parameter;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class CatalogFiltersTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    private Category $category;

    /** @var array<string, int> */
    private array $values = [];

    private function parameter(string $name, ?string $split, array $values): Parameter
    {
        $this->category ??= Category::create(['slug' => 'receipt-printers']);
        $parameter = Parameter::create(['type' => 'string', 'is_filter' => $split !== null, 'filter_split' => $split]);
        foreach (['uz', 'ru', 'en'] as $lang) {
            $parameter->translations()->create(['lang' => $lang, 'name' => $name]);
        }
        foreach ($values as $value) {
            $row = $parameter->values()->create();
            $row->translations()->create(['lang' => 'uz', 'name' => $value]);
            $this->values[$value] = $row->id;
        }
        $this->category->parameters()->attach($parameter->id);

        return $parameter;
    }

    private function printer(string $model, array $values): void
    {
        Product::create(['is_published' => true, 'category_id' => $this->category->id, 'slug' => strtolower($model), 'model_number' => $model])
            ->parameterValues()->attach(array_map(fn ($v) => $this->values[$v], $values));
    }

    /** @return string[] */
    private function found(array $has): array
    {
        return $this->get(route('catalog.category', ['slug' => 'receipt-printers', 'has' => $has]))->assertOk()
            ->viewData('products')->pluck('model_number')->sort()->values()->all();
    }

    public function test_ranges_and_single_ports(): void
    {
        $speed = $this->parameter('Tezlik', '101,200,300', ['90 mm/s', '101 mm/s', '152.4 mm/s', '200 mm/s', '300 mm/s']);
        $port = $this->parameter('Interfeys', 'parts', ['USB', 'USB + LAN', 'USB + Ethernet', 'USB + Simsiz (Wi-Fi)', 'USB Host + Scanner']);
        $this->printer('A', ['90 mm/s', 'USB']);
        $this->printer('B', ['101 mm/s', '152.4 mm/s', 'USB + LAN', 'USB']);
        $this->printer('C', ['200 mm/s', 'USB + Ethernet', 'USB + Simsiz (Wi-Fi)']);
        $this->printer('D', ['300 mm/s', 'USB Host + Scanner']);

        $features = $this->get(route('catalog.category', 'receipt-printers'))->assertOk()->assertSee('101–199 mm/s')->viewData('features');
        $this->assertSame([
            '≤ 100 mm/s' => 1, '101–199 mm/s' => 1, '200–299 mm/s' => 1, '≥ 300 mm/s' => 1,
            'USB' => 3, 'LAN' => 2, 'Wi-Fi' => 1,
        ], $features->pluck('count', 'name')->all());

        $s = fn (int $from) => "p{$speed->id}-{$from}";
        $p = fn (string $name) => "p{$port->id}-{$name}";
        $this->assertSame(['A', 'D'], $this->found([$s(0), $s(300)]));   // either range
        $this->assertSame(['B', 'C'], $this->found([$p('lan')]));
        $this->assertSame(['C'], $this->found([$p('lan'), $p('wi-fi')]));   // both ports
        $this->assertSame(['B'], $this->found([$p('lan'), $s(101)]));
        $this->assertSame(['A', 'B', 'C', 'D'], $this->found(["p{$port->id}-fax", 'x']));
        $this->assertSame([], $this->found([$p('bluetooth')]));   // no model has it
    }

    public function test_admin_sets_how_a_filter_lists_values(): void
    {
        $speed = $this->parameter('Tezlik', null, ['90 mm/s']);
        $this->actingAs($this->makeAdmin());
        $form = ['name_uz' => 'Tezlik', 'name_ru' => 'Скорость', 'name_en' => 'Speed', 'type' => 'string', 'is_filter' => 1];
        $url = route('admin.parameters.update', $speed);

        foreach (['', '100, abc', '0,5', '1,,2'] as $wrong) {
            $this->put($url, $form + ['filter_mode' => 'ranges', 'filter_bounds' => $wrong])->assertSessionHasErrors('filter_bounds');
        }
        $this->put($url, $form + ['filter_mode' => 'ranges', 'filter_bounds' => '200, 101 ,200'])->assertSessionHasNoErrors();
        $this->assertSame('101,200', $speed->fresh()->filter_split);
        $this->get(route('admin.parameters.edit', $speed))->assertOk()->assertSee('value="101, 200"', false);

        $this->put($url, ['name_uz' => 'Tezlik'] + $form)->assertSessionHasNoErrors();   // the quick edit has no such field
        $this->assertSame('101,200', $speed->fresh()->filter_split);
        $this->put($url, $form + ['filter_mode' => ''])->assertSessionHasNoErrors();
        $this->assertNull($speed->fresh()->filter_split);

        // Speed stays in the "missing data" list even as a filter; a plain filter does not.
        $this->printer('GAP', []);
        $this->assertSame(0, Product::missingSpecs()->count());
        $speed->update(['filter_split' => '101']);
        $this->assertSame(1, Product::missingSpecs()->count());
        $this->assertSame('Tezlik', Product::firstWhere('model_number', 'GAP')->missingSpecNames());
    }
}
