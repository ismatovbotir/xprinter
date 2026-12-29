<?php

namespace Tests\Feature;

use App\Livewire\Admin\ProductForm;
use App\Livewire\ServiceRequestForm;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use Database\Seeders\UnitSeeder;
use Database\Seeders\XprinterCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class PartsAndUnitsTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        (new UnitSeeder)->run();
        (new XprinterCatalogSeeder)->seedPartCategories();
    }

    private function part(string $category = 'addon-cutter', string $model = 'CUTTER-1'): Product
    {
        return $this->makeProduct(['category_id' => Category::where('slug', $category)->value('id'), 'model_number' => $model, 'slug' => strtolower($model)]);
    }

    private function url(Product $p): string
    {
        return route('products.show', [$p->category->slug, $p->slug]);
    }

    public function test_admin_saves_a_part_with_printers_and_units(): void
    {
        Storage::fake('public');
        $printer = $this->makeProduct();
        $otherPart = $this->part('spare-boards', 'BOARD-1');

        $form = Livewire::actingAs($this->makeAdmin())->test(ProductForm::class)
            ->set('categoryId', (string) Category::where('slug', 'addon-peeler')->value('id'))
            ->assertSee('Mos keladigan printerlar')
            ->set('modelNumber', 'PEEL-1')->set('nameUz', 'P')->set('nameRu', 'P')->set('nameEn', 'P')
            ->set('newPhotos', [UploadedFile::fake()->image('a.png')])   // one photo is enough for a part
            ->set('fits', [(string) $printer->id, (string) $otherPart->id])
            ->set('units', [['unit' => 'box', 'quantity' => '20'], ['unit' => 'box', 'quantity' => '1']])
            ->call('save')->assertHasErrors(['units.1.unit', 'units.1.quantity']);
        $form->set('units.1', ['unit' => 'pallet', 'quantity' => '400'])->call('save')->assertHasNoErrors();

        $part = Product::where('model_number', 'PEEL-1')->sole();
        $this->assertSame([$printer->id], $part->fits()->pluck('products.id')->all());   // a part never fits a part
        $this->assertSame(['box' => 20, 'pallet' => 400], $part->units->pluck('quantity', 'unit')->all());

        Livewire::test(ProductForm::class, ['product' => $part])->assertSet('units.0', ['unit' => 'box', 'quantity' => '20'])
            ->call('removeUnit', 1)->call('save')->assertHasNoErrors();
        $this->assertSame(['box'], $part->units()->pluck('unit')->all());
    }

    public function test_admin_chooses_the_parts_on_the_printer_page(): void
    {
        $printer = $this->makeProduct();
        $other = $this->makeProduct();
        $cutter = $this->part();
        $board = $this->part('spare-boards', 'BOARD-1');
        $board->update(['is_published' => false]);
        $printer->fittingParts()->attach([$cutter->id]);
        foreach (['uz', 'ru', 'en'] as $lang) {
            $printer->translations()->updateOrCreate(['lang' => $lang], ['name' => 'P']);
        }
        for ($i = 0; $i < ProductForm::MIN_PHOTOS; $i++) {
            $printer->photos()->create(['path' => "products/p{$i}.png", 'sort_order' => $i]);
        }

        $form = Livewire::actingAs($this->makeAdmin())->test(ProductForm::class, ['product' => $printer])
            ->assertSet('parts', [(string) $cutter->id])
            ->assertSeeInOrder(["Qo'shimcha qurilmalar: Kesgich (cutter)", 'CUTTER-1', 'Ehtiyot qismlar: Platalar', 'BOARD-1', '(qoralama)'])
            ->set('parts', [(string) $board->id, (string) $other->id]);   // a printer is not a part

        // Added meanwhile on the part's own page: saving the printer must not undo it.
        $late = $this->part('addon-peeler', 'PEEL-9');
        $late->fits()->attach($printer);
        $form->call('save')->assertHasNoErrors();
        $this->assertEqualsCanonicalizing([$board->id, $late->id], $printer->fittingParts()->pluck('products.id')->all());

        // "Refresh the list" shows such a part ticked, and it can be removed like the others.
        $form = Livewire::test(ProductForm::class, ['product' => $printer]);
        $cutter->fits()->attach($printer);
        $form->call('refreshParts')->assertSet('parts', fn ($ids) => in_array((string) $cutter->id, $ids, true) && count($ids) === 3)
            ->set('parts', [])->call('save')->assertHasNoErrors();
        $this->assertSame(0, $printer->fittingParts()->count());
    }

    public function test_a_part_has_no_parts_tab_and_starts_with_the_chosen_printer(): void
    {
        $printer = $this->makeProduct();
        $root = Category::where('slug', 'spare-parts')->value('id');

        $this->actingAs($this->makeAdmin())->get(route('admin.products.create'))->assertOk()->assertSee("Ehtiyot va qo'shimcha qismlar", false)->assertSee("hali qismlar yo'q", false);
        $this->get(route('admin.products.create', ['category' => $root, 'printer' => $printer->id]))->assertOk()
            ->assertSee('Mos keladigan printerlar')->assertDontSee("Ehtiyot va qo'shimcha qismlar", false)
            ->assertSee('&quot;fits&quot;:[[&quot;'.$printer->id.'&quot;]', false);
    }

    public function test_printers_still_need_four_photos(): void
    {
        Livewire::actingAs($this->makeAdmin())->test(ProductForm::class)
            ->set('categoryId', (string) Category::firstOrCreate(['slug' => 'receipt'])->id)->assertDontSee('Mos keladigan printerlar')
            ->set('modelNumber', 'XP-1')->set('nameUz', 'P')->set('nameRu', 'P')->set('nameEn', 'P')
            ->call('save')->assertHasErrors('newPhotos');
    }

    public function test_printer_and_part_pages_link_to_each_other(): void
    {
        $printer = $this->makeProduct();
        $part = $this->part();
        $part->fits()->attach($printer);
        $part->units()->create(['unit' => 'box', 'quantity' => 24]);

        $this->get($this->url($printer))->assertOk()->assertSee(__('parts.for_accessories', [], 'uz'))->assertSee($this->url($part))->assertSee(__('product.warranty_label', [], 'uz'));
        $this->get($this->url($part))->assertOk()->assertSee(__('parts.fits', [], 'uz'))->assertSee($this->url($printer))
            ->assertSee('1 quti = 24 dona')->assertDontSee(__('product.warranty_label', [], 'uz'))->assertDontSee('id="tab-files"', false);
    }

    public function test_parts_come_after_printers_and_stay_out_of_printer_lists(): void
    {
        $printer = $this->makeProduct();
        $this->travel(1)->minutes();
        $part = $this->part();

        $this->get(route('catalog'))->assertOk()->assertSeeInOrder([$printer->model_number, $part->model_number]);
        $this->get(route('catalog.category', 'accessories'))->assertOk()->assertSee($part->model_number);
        Livewire::test(ServiceRequestForm::class)->assertSee($printer->model_number)->assertDontSee($part->model_number);
        $this->actingAs($this->makeUser('producer'))->get(route('producer.serials.import'))->assertOk()->assertDontSee($part->model_number);

        $row = collect($this->getJson(route('feed.catalog'))->json('products'))->firstWhere('slug', $part->slug);
        $this->assertSame(['pcs' => 1], $row['units']);
    }

    public function test_parts_are_easy_to_find_before_and_after_they_are_added(): void
    {
        $cutters = Category::where('slug', 'addon-cutter')->sole();
        $this->get(route('home'))->assertOk()->assertSee(__('front.parts_title'))->assertSee(route('catalog.category', 'spare-print-heads'));
        $this->get(route('catalog'))->assertOk()->assertSee(route('catalog.category', 'accessories'));

        $this->actingAs($this->makeAdmin());
        $add = route('admin.products.create', ['category' => $cutters->id]);
        $this->get(route('admin.dashboard'))->assertSee(route('admin.parts.index'));
        $this->get(route('admin.parts.index'))->assertOk()->assertSee($add)->assertSee("Hali qo'shilmagan", false);
        $this->get($add)->assertOk()->assertSee('Mos keladigan printerlar');   // category already chosen

        $part = $this->part();
        $this->get(route('admin.parts.index'))->assertSee('CUTTER-1')->assertSee('Belgilanmagan');
        $part->fits()->attach($this->makeProduct(['model_number' => 'XP-FIT', 'slug' => 'xp-fit']));
        $this->get(route('admin.parts.index'))->assertSee('XP-FIT')->assertDontSee('Belgilanmagan');

        $this->actingAs($this->makeUser('owner', $this->makeCompany()))->get(route('admin.parts.index'))->assertForbidden();
    }

    public function test_admin_manages_the_list_of_units(): void
    {
        $this->actingAs($this->makeAdmin());
        $names = ['name_uz' => 'Rulon', 'name_ru' => 'Рулон', 'name_en' => 'Roll'];
        $this->post(route('admin.units.store'), $names)->assertRedirect(route('admin.units.index'));
        $roll = Unit::where('code', 'roll')->sole();
        $this->post(route('admin.units.store'), $names)->assertSessionHasErrors(['name_uz', 'name_ru', 'name_en']);
        $this->post(route('admin.units.store'), ['name_uz' => 'Dona'] + $names)->assertSessionHasErrors('name_uz');

        $unit = $this->makeProduct()->units()->create(['unit' => 'roll', 'quantity' => 5]);
        $this->assertSame('1 rulon = 5 dona', $unit->label());
        $this->get(route('admin.units.index'))->assertOk()->assertSee('Rulon')->assertSee('Dona');
        $this->delete(route('admin.units.destroy', $roll))->assertSessionHas('error');

        $this->put(route('admin.units.update', $roll), ['name_uz' => "O'ram"] + $names)->assertSessionHasNoErrors();
        $this->assertSame('roll', $roll->fresh()->code);
        $unit->delete();
        $this->delete(route('admin.units.destroy', $roll))->assertSessionHas('success');

        $this->actingAs($this->makeOwnerWithCompany())->get(route('admin.units.index'))->assertForbidden();
    }

    public function test_dealer_sets_a_price_for_a_whole_box(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $owner->company->startTrial();
        $owner->company->update(['vat_status' => 'payer']);
        $product = $this->makeProduct(['min_price' => 100]);
        $box = $product->units()->create(['unit' => 'box', 'quantity' => 10]);
        $foreign = $this->makeProduct()->units()->create(['unit' => 'box', 'quantity' => 3]);

        $form = ['product_id' => $product->id, 'price_retail' => 200, 'price_wholesale' => 150, 'currency' => 'uzs'];
        $this->actingAs($owner)->get(route('marketplace.assortiment.create'))->assertOk()->assertSee('unit-prices');
        // Ten pieces at the lowest price are 1000 for the buyer: 800 + VAT is below that.
        $this->post(route('marketplace.assortiment.store'), $form + ['unit_prices' => [$box->id => ['retail' => 800]]])->assertSessionHasErrors("unit_prices.{$box->id}.retail");
        $this->post(route('marketplace.assortiment.store'), $form + ['unit_prices' => [$box->id => ['wholesale' => 800]]])->assertSessionHasErrors("unit_prices.{$box->id}.retail");
        $this->post(route('marketplace.assortiment.store'), $form + ['unit_prices' => [$box->id => ['retail' => 1500, 'wholesale' => 1200], $foreign->id => ['retail' => 5000]]])->assertSessionHasNoErrors();

        $item = $owner->company->companyProducts()->sole();
        $this->assertSame([1500, 1200], [$item->unitPrices()->sole()->retail, $item->unitPrices()->sole()->wholesale]);
        $this->get(route('marketplace.assortiment.edit', $item))->assertOk();
        $this->get(route('marketplace.assortiment.index'))->assertOk()->assertSee('1 quti = 10 dona');
        $this->get($this->url($product))->assertOk()->assertSee('1 quti (10 dona)')->assertSee('1 680');   // with VAT

        // The floor went up later: the admin sees the box as well.
        $product->update(['min_price' => 170]);
        $this->actingAs($this->makeAdmin())->get(route('admin.price-floor.index'))->assertOk()->assertSee('1 quti = 10 dona');

        // Another number of pieces makes the price wrong.
        $box->update(['quantity' => 12]);
        $this->assertSame(0, $item->unitPrices()->count());

        $this->actingAs($owner);
        $this->put(route('marketplace.assortiment.update', $item), ['unit_prices' => [$box->id => ['retail' => 2400]]] + $form)->assertSessionHasNoErrors();
        $this->put(route('marketplace.assortiment.update', $item), ['unit_prices' => [$box->id => ['retail' => '']]] + $form)->assertSessionHasNoErrors();
        $this->assertSame(0, $item->unitPrices()->count());
    }

    public function test_own_dollar_rate_changes_box_prices_too(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $product = $this->makeProduct(['min_price' => 1000000]);
        $box = $product->units()->create(['unit' => 'box', 'quantity' => 10]);
        $item = $owner->company->companyProducts()->create(['product_id' => $product->id, 'is_available' => true]);
        $item->prices()->create(['type' => 'retail', 'value' => 200, 'currency' => 'usd']);
        $item->unitPrices()->create(['product_unit_id' => $box->id, 'retail' => 900]);
        $this->actingAs($owner);

        $rows = $this->postJson(route('marketplace.rate.preview'), ['rate' => 12000, 'round_to' => 1000])->assertOk()->json('items');
        $this->assertSame([2400000, 10800000], array_column($rows, 'new'));
        // 200 x 11 000 is fine for one piece, 900 x 11 000 is not for a box of ten.
        $this->postJson(route('marketplace.rate.preview'), ['rate' => 11000, 'round_to' => 1000])->assertJsonValidationErrors('rate');
    }
}
