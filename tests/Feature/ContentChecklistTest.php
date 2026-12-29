<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\File;
use App\Models\Parameter;
use App\Models\Product;
use App\Services\ContentChecklist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class ContentChecklistTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    private function printer(string $model, Category $category, array $texts, array $attrs = []): Product
    {
        $product = Product::create($attrs + ['is_published' => true, 'category_id' => $category->id, 'slug' => strtolower($model), 'model_number' => $model]);
        foreach ($texts as $lang => $text) {
            $product->translations()->create(['lang' => $lang, 'name' => "Printer {$model}", 'description' => $text]);
        }

        return $product;
    }

    public function test_it_lists_what_each_model_lacks(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/real.webp', str_repeat('x', 7000));
        Storage::disk('public')->put('products/tiny.png', str_repeat('x', 3000));
        $labels = Category::create(['slug' => 'label-printers']);
        $receipts = Category::create(['slug' => 'receipt-printers']);
        $width = Parameter::create(['type' => 'string']);
        $width->translations()->create(['lang' => 'uz', 'name' => 'Kenglik']);
        $value = $width->values()->create();
        $labels->parameters()->attach($width->id);
        File::create(['name' => 'Label driver', 'kind' => 'driver', 'printer_type' => 'label', 'file_path' => 'drivers/a.zip']);
        File::create(['name' => 'Receipt driver', 'kind' => 'driver', 'printer_type' => 'receipt']);   // no file yet
        File::create(['name' => 'Tool', 'kind' => 'utility', 'printer_type' => 'all', 'file_path' => 'drivers/t.zip']);

        $own = ['uz' => 'Shu model uchun matn', 'ru' => 'Свой текст', 'en' => 'Own text'];
        $full = $this->printer('FULL', $labels, $own, ['photo' => 'products/real.webp', 'specs' => ['a' => '1', 'b' => '2', 'c' => '3', 'd' => '4', 'e' => '5']]);
        foreach (range(1, 4) as $i) {
            $full->photos()->create(['path' => 'products/real.webp', 'sort_order' => $i]);
        }
        $full->parameterValues()->attach($value->id);
        $gap = $this->printer('GAP', $labels, [
            'uz' => "Xprinter GAP — printer. O'zbekistonda rasmiy kafolat va servis bilan.",
            'ru' => 'Xprinter GAP — принтер. Официальная гарантия и сервис в Узбекистане.',
            'en' => "• Printing\n• Cutter",
        ], ['photo' => 'products/tiny.png', 'specs' => ['a' => '1']]);
        $gap->photos()->create(['path' => 'products/tiny.png', 'sort_order' => 1]);
        $this->printer('RCPT', $receipts, ['en' => 'Printer RCPT'] + $own, ['is_published' => false]);

        $rows = ContentChecklist::rows()->mapWithKeys(fn ($r) => [$r['product']->model_number => $r['missing']])->all();
        $this->assertSame([
            'GAP' => ['photo' => 'Haqiqiy surat emas', 'specs' => '1 ta qator', 'parameters' => 'Kenglik', 'text' => 'UZ, RU, EN'],
            'FULL' => [],
            'RCPT' => ['photo' => "Rasm yo'q", 'specs' => '0 ta qator', 'driver' => "Fayl yo'q", 'text' => 'EN'],
        ], $rows);

        $this->get(route('admin.checklist'))->assertRedirect();
        $this->actingAs($this->makeAdmin());
        $models = fn (array $query) => collect($this->get(route('admin.checklist', $query))->assertOk()->viewData('models')->items())->map(fn ($r) => $r['product']->model_number)->values()->all();
        $this->assertSame(['GAP', 'RCPT'], $models([]));
        $this->assertSame(['FULL'], $models(['status' => 'done']));
        $this->assertSame(['RCPT'], $models(['check' => 'driver']));
        $this->assertSame(['GAP'], $models(['category_id' => $labels->id, 'check' => 'nothing']));
        $this->assertSame(['RCPT'], $models(['status' => 'draft', 'check' => 'text']));
        $this->get(route('admin.checklist'))->assertSee('Tayyor: 1 / 3')->assertSee('tab=photo', false);
        $this->get('/admin/content-check?check[]=x&status[]=y&category_id[]=1')->assertOk();

        $this->get(route('admin.products.edit', ['product' => $gap, 'tab' => 'specs']))->assertOk()->assertSee('&quot;activeTab&quot;:&quot;specs&quot;', false);
        $this->get(route('admin.products.edit', ['product' => $gap, 'tab' => 'x']))->assertOk()->assertSee('&quot;activeTab&quot;:&quot;basic&quot;', false);

        $this->actingAs($this->makeProducer())->get(route('admin.checklist'))->assertForbidden();
    }
}
