<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Parameter;
use App\Models\ParameterValue;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSpecsTest extends TestCase
{
    use RefreshDatabase;

    private function param(string $name, array $values): array
    {
        $p = Parameter::create([]);
        $p->translations()->create(['lang' => 'uz', 'name' => $name]);
        $vals = [];
        foreach ($values as $v) {
            $pv = ParameterValue::create(['parameter_id' => $p->id]);
            $pv->translations()->create(['lang' => 'uz', 'name' => $v]);
            $vals[] = $pv;
        }
        return [$p, $vals];
    }

    public function test_specs_follow_category_order_and_variants_are_listed_separately(): void
    {
        $cat = Category::create(['slug' => 'receipt-printers']);
        [$speed, [$s250]]          = $this->param('Speed', ['250 mm/s']);
        [$iface, [$usb, $usbLan]]  = $this->param('Interface', ['USB', 'USB + LAN']);
        [$width, [$w80]]           = $this->param('Width', ['80 mm']);

        $cat->parameters()->attach($width->id, ['sort_order' => 1, 'is_variant' => false]);
        $cat->parameters()->attach($speed->id, ['sort_order' => 2, 'is_variant' => false]);
        $cat->parameters()->attach($iface->id, ['sort_order' => 0, 'is_variant' => true]);

        $p = Product::create(['is_published' => true, 'category_id' => $cat->id, 'slug' => 'xp-q890k', 'model_number' => 'XP-Q890K']);
        // Inserted out of order on purpose.
        $p->parameterValues()->attach([$s250->id, $usbLan->id, $w80->id, $usb->id]);

        $rows = Product::with(['parameterValues.parameter.translations', 'category.parameters'])->find($p->id)->parameterRows();
        $this->assertSame([$iface->id, $width->id, $speed->id], $rows->pluck('parameter.id')->all());
        $this->assertSame([true, false, false], $rows->pluck('variant')->all());

        $this->get(route('products.show', ['category' => $cat->slug, 'slug' => $p->slug]))
            ->assertOk()
            ->assertSeeInOrder(['id="prod-specs-title"', 'Width', '80 mm', 'Speed', '250 mm/s',
                                'id="prod-variants-title"', 'Interface', 'USB', 'USB + LAN'], false);
    }
}
