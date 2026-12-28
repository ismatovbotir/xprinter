<?php

namespace Tests\Feature;

use App\Livewire\Admin\ProductForm;
use App\Livewire\ServiceRequestForm;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class PartsAndUnitsTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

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
            ->set('units', ['box' => '20', 'pallet' => '10'])
            ->call('save')->assertHasErrors('units.pallet');
        $form->set('units.pallet', '400')->call('save')->assertHasNoErrors();

        $part = Product::where('model_number', 'PEEL-1')->sole();
        $this->assertSame([$printer->id], $part->fits()->pluck('products.id')->all());   // a part never fits a part
        $this->assertSame(['box' => 20, 'pallet' => 400], $part->units->pluck('quantity', 'unit')->all());

        Livewire::test(ProductForm::class, ['product' => $part])->assertSet('units.box', '20')
            ->set('units.pallet', '')->call('save')->assertHasNoErrors();
        $this->assertSame(['box'], $part->units()->pluck('unit')->all());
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

        $this->get($this->url($printer))->assertOk()->assertSee(__('parts.for_accessories', [], 'uz'))->assertSee($this->url($part))->assertSee('Factory warranty');
        $this->get($this->url($part))->assertOk()->assertSee(__('parts.fits', [], 'uz'))->assertSee($this->url($printer))
            ->assertSee('1 quti = 24 dona')->assertDontSee('Factory warranty')->assertDontSee($part->officialDownloadsUrl());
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
}
