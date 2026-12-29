<?php

namespace Tests\Feature;

use App\Livewire\Admin\ProductForm;
use App\Models\Category;
use App\Models\Parameter;
use App\Models\Product;
use Database\Seeders\FactoryParameterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class FactoryParametersTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    private Category $label;

    private function printer(string $model, array $specs): Product
    {
        $this->label ??= Category::create(['slug' => 'label-printers']);

        return Product::create(['is_published' => true, 'category_id' => $this->label->id, 'slug' => strtolower($model), 'model_number' => $model, 'specs' => $specs]);
    }

    /** @return string[] */
    private function values(Product $product, string $parameter): array
    {
        return $product->parameterValues()->whereHas('parameter.translations', fn ($q) => $q->where('name', $parameter))
            ->with('translations')->orderBy('parameter_values.id')->get()->map(fn ($v) => $v->translations->firstWhere('lang', 'en')->name)->all();
    }

    public function test_parameters_are_read_from_factory_specs_once_and_filter_the_catalog(): void
    {
        $lan = $this->printer('XP-1', [
            'Driver' => 'Windows/Linux/Mac', 'SDK' => 'iOS/Android/Windows', 'Interface' => 'USB+Lan', 'Emulation' => 'TSPL, ZPL, ESC/POS Optional',
            'Max. Print Width' => '4.09 in./104 mm / 4.25 in./108 mm', '2D Barcode' => 'QR CODE / PDF417', 'Media Types' => 'Continuous, Gap, Black mark, Fan~fold',
        ]);
        $usb = $this->printer('XP-365B', ['Driver' => 'Windows', 'SDK' => 'iOS/Android', 'Interface' => 'USB', 'Print width' => 'Max.48~80±0.5mm', 'Emulation' => 'TSPL, ESC/POS']);
        $empty = $this->printer('XP-3', []);

        $this->seed(FactoryParameterSeeder::class);

        $this->assertSame(['Windows', 'Linux', 'macOS', 'Android', 'iOS'], $this->values($lan, 'Operating system'));
        $this->assertSame(['Windows'], $this->values($usb, 'Operating system'));   // a phone can't print over a USB cable
        $this->assertSame(['104 mm', '108 mm'], $this->values($lan, 'Print width'));   // 203 and 300 dpi versions
        $this->assertSame(['80 mm'], $this->values($usb, 'Print width'));
        $this->assertSame(['TSPL', 'ZPL'], $this->values($lan, 'Command language'));
        $this->assertSame(['ESC/POS', 'TSPL'], $this->values($usb, 'Command language'));
        $this->assertSame(['QR', 'PDF417'], $this->values($lan, '2D codes'));
        $this->assertSame(['Continuous roll', 'Gap labels', 'Black mark', 'Fan-fold'], $this->values($lan, 'Paper type'));
        $this->assertSame(['Shops and supermarkets', 'Clinics'], $this->values($usb, 'Industry'));
        $this->assertSame(0, $empty->parameterValues()->count());
        $this->assertFalse(Parameter::whereHas('translations', fn ($q) => $q->where('name', 'Battery'))->sole()->categories()->exists());

        $linux = $lan->parameterValues()->whereHas('translations', fn ($q) => $q->where('name', 'Linux'))->sole();
        $found = $this->get(route('catalog.category', ['slug' => 'label-printers', 'has' => ["v{$linux->id}"]]))->assertOk()
            ->assertSee('Operatsion tizim')->viewData('products');
        $this->assertSame(['XP-1'], $found->pluck('model_number')->all());

        // The admin unticked something: a second run leaves it so.
        $lan->parameterValues()->detach($linux->id);
        $this->seed(FactoryParameterSeeder::class);
        $this->assertSame(['Windows', 'macOS', 'Android', 'iOS'], $this->values($lan, 'Operating system'));
        $this->assertSame(7, Parameter::count());
    }

    public function test_admin_edits_factory_specs(): void
    {
        $product = $this->printer('XP-1', ['Weight' => '1 KG', 'NV Flash' => '256 Kbytes']);
        foreach (['uz', 'ru', 'en'] as $lang) {
            $product->translations()->create(['lang' => $lang, 'name' => 'XP-1', 'description' => 'x']);
        }
        foreach (range(1, 4) as $i) {
            $product->photos()->create(['path' => "products/{$i}.webp", 'sort_order' => $i]);
        }
        $this->actingAs($this->makeAdmin());

        $form = Livewire::test(ProductForm::class, ['product' => $product])
            ->assertSet('specs.0', ['name' => 'Weight', 'value' => '1 KG'])
            ->set('specsPaste', "weight: 0.9 KG\nCutter life\t1.5 million cuts\nDimensions : 1:2 mm\nno value\n")->call('pasteSpecs')
            ->call('removeSpec', 1)->call('addSpec')
            ->set('specs.3', ['name' => 'Weight', 'value' => 'again'])->call('save')->assertHasErrors('specs.3')->assertSet('activeTab', 'specs');
        $this->assertSame('1 KG', $product->fresh()->specs['Weight']);

        $form->set('specs.3', ['name' => ' Driver: ', 'value' => "<b>Windows</b>\n Linux"])->call('addSpec')->call('save')->assertHasNoErrors();
        $this->assertSame(['Weight' => '0.9 KG', 'Cutter life' => '1.5 million cuts', 'Dimensions' => '1:2 mm', 'Driver' => '<b>Windows</b> Linux'], $product->fresh()->specs);
        $this->get(route('products.show', ['label-printers', 'xp-1']))->assertOk()->assertSee('0.9 KG')->assertDontSee('<b>Windows</b>', false);
    }
}
