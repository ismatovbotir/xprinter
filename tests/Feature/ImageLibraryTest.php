<?php

namespace Tests\Feature;

use App\Livewire\Admin\ImageLibrary;
use App\Livewire\Admin\ProductForm;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ImageLibraryTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->category = Category::create(['slug' => 'receipt-printers']);
    }

    private function image(string $name): string
    {
        Storage::disk('public')->put("products/{$name}", 'img');
        return "products/{$name}";
    }

    private function productWithPhotos(string $model, array $paths): Product
    {
        $p = Product::create(['is_published' => true, 'category_id' => $this->category->id, 'slug' => strtolower($model), 'model_number' => $model, 'photo' => $paths[0] ?? null]);
        foreach ($paths as $i => $path) {
            $p->photos()->create(['path' => $path, 'sort_order' => $i]);
        }
        return $p;
    }

    public function test_library_lists_server_images_with_usage_and_filters(): void
    {
        $used   = $this->image('used.png');
        $unused = $this->image('unused.png');
        Storage::disk('public')->put('products/notes.txt', 'x');
        Storage::disk('public')->put('downloads/driver.png', 'x');
        $this->productWithPhotos('XP-Q890K', [$used]);

        Livewire::test(ImageLibrary::class)
            ->call('show')
            ->assertSee(ImageLibrary::publicUrl($used))->assertSee(ImageLibrary::publicUrl($unused))->assertSee('XP-Q890K')
            ->assertDontSee('notes.txt')->assertDontSee('driver.png')
            ->set('unusedOnly', true)
            ->assertDontSee(ImageLibrary::publicUrl($used))->assertSee(ImageLibrary::publicUrl($unused))
            ->set('unusedOnly', false)
            ->set('search', 'q890')
            ->assertSee(ImageLibrary::publicUrl($used))->assertDontSee(ImageLibrary::publicUrl($unused));
    }

    public function test_upload_stores_in_library_and_preselects_then_confirm_dispatches(): void
    {
        $c = Livewire::test(ImageLibrary::class)
            ->call('show')
            ->set('uploads', [UploadedFile::fake()->image('new.png')]);

        $path = $c->get('selected')[0];
        $this->assertStringStartsWith('products/', $path);
        Storage::disk('public')->assertExists($path);

        $c->call('confirm')->assertDispatched('library-picked', paths: [$path])->assertSet('open', false);
    }

    public function test_toggle_rejects_paths_outside_library_and_excluded(): void
    {
        $ok = $this->image('a.png');

        Livewire::test(ImageLibrary::class)
            ->call('show', exclude: [$ok])
            ->call('toggle', $ok)
            ->call('toggle', '../.env')
            ->call('toggle', 'downloads/x.png')
            ->assertSet('selected', []);
    }

    public function test_picked_images_count_toward_minimum_and_are_linked_without_copy(): void
    {
        $paths = array_map(fn ($n) => $this->image("lib{$n}.png"), [1, 2, 3, 4]);

        Livewire::test(ProductForm::class)
            ->set('categoryId', (string) $this->category->id)
            ->set('modelNumber', 'XP-NEW')->set('slug', 'xp-new')
            ->set('nameUz', 'a')->set('nameRu', 'b')->set('nameEn', 'c')
            ->call('addPickedPhotos', paths: [...$paths, '../secret.png', $paths[0]])
            ->assertSet('pickedPhotos', $paths)
            ->call('save')
            ->assertHasNoErrors();

        $product = Product::firstWhere('slug', 'xp-new');
        $this->assertSame($paths, $product->photos()->pluck('path')->all());
        $this->assertSame($paths[0], $product->photo);
        $this->assertCount(4, Storage::disk('public')->files('products'));
    }

    public function test_deleting_one_or_selected_images_removes_files_and_product_links(): void
    {
        [$main, $second, $free, $mine] = array_map(fn ($n) => $this->image("{$n}.png"), ['main', 'second', 'free', 'mine']);
        $p = $this->productWithPhotos('XP-A', [$main, $second]);

        $c = Livewire::test(ImageLibrary::class)->call('show', exclude: [$mine])
            ->call('askDelete', $free)->assertSet('deleting', [$free])->assertDontSee('ulardan ham olib tashlanadi');
        Storage::disk('public')->assertExists($free);   // nothing is deleted before the answer
        $c->call('cancelDelete')->assertSet('deleting', []);
        $c->call('deleteConfirmed');
        Storage::disk('public')->assertExists($free);

        $c->call('toggle', $main)->call('toggle', $free)->call('askDelete')
            ->assertSee('ulardan ham olib tashlanadi')->assertSee('XP-A')
            ->call('deleteConfirmed')
            ->assertSet('selected', [])->assertSet('deleting', [])->assertSee("2 ta rasm o'chirildi");

        Storage::disk('public')->assertMissing([$main, $free]);
        Storage::disk('public')->assertExists([$second, $mine]);
        $this->assertSame($second, $p->fresh()->photo);
        $this->assertSame([$second], $p->photos()->pluck('path')->all());
    }

    public function test_delete_refuses_files_outside_the_library_current_product_and_pending_parts(): void
    {
        $mine = $this->image('mine.png');
        $part = $this->image('part.png');
        Storage::disk('public')->put('banners/x.png', 'x');
        \App\Models\PartRequest::create(['category_id' => $this->category->id, 'name' => 'Cutter', 'photo' => $part, 'printer_ids' => [], 'status' => 'pending']);

        Livewire::test(ImageLibrary::class)->call('show', exclude: [$mine])
            ->set('deleting', [$mine, $part, 'banners/x.png', 'products/../banners/x.png'])
            ->call('deleteConfirmed')->assertSee('tekshiruv kutayotgan');

        Storage::disk('public')->assertExists([$mine, $part, 'banners/x.png']);
    }

    public function test_select_shown_takes_all_unused_images(): void
    {
        $used = $this->image('used.png');
        $free = [$this->image('f1.png'), $this->image('f2.png')];
        $this->productWithPhotos('XP-A', [$used]);

        $c = Livewire::test(ImageLibrary::class)->call('show')->set('unusedOnly', true)->call('selectShown');
        $this->assertEqualsCanonicalizing($free, $c->get('selected'));
    }

    public function test_removing_shared_photo_keeps_file_used_elsewhere(): void
    {
        $shared = $this->image('shared.png');
        $own    = $this->image('own.png');
        $a = $this->productWithPhotos('XP-A', [$shared, $own]);
        $this->productWithPhotos('XP-B', [$shared]);

        $c = Livewire::test(ProductForm::class, ['product' => $a]);
        $c->call('removeExistingPhoto', $a->photos()->where('path', $shared)->value('id'));
        $c->call('removeExistingPhoto', $a->photos()->where('path', $own)->value('id'));

        Storage::disk('public')->assertExists($shared);
        Storage::disk('public')->assertMissing($own);
    }
}
