<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\File;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\UiTranslationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DriverTypesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(UiTranslationSeeder::class);
        Storage::fake('public');
    }

    private function driver(string $name, string $type, array $os, string $kind = 'driver'): File
    {
        Storage::disk('public')->put("downloads/{$name}.zip", 'x');

        return File::create(['name' => $name, 'kind' => $kind, 'printer_type' => $type, 'os' => $os,
            'file_path' => "downloads/{$name}.zip", 'file_name' => "{$name}.zip", 'file_type' => 'zip', 'file_size' => 1]);
    }

    public function test_admin_creates_entry_then_replaces_file_and_name_and_link_stay(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $data = ['name' => 'Xprinter Receipt Driver Windows', 'kind' => 'driver', 'printer_type' => 'receipt', 'os' => ['windows']];

        $this->get(route('admin.drivers.create'))->assertOk();
        $this->post(route('admin.drivers.store'), $data)->assertSessionHasNoErrors()->assertRedirect(route('admin.drivers.index'));
        $driver = File::sole();
        $link = route('support.drivers.download', $driver);
        $this->get($link)->assertNotFound();
        $this->get(route('support.drivers.index'))->assertOk()->assertDontSee($driver->name);
        $this->get(route('admin.drivers.index'))->assertOk()->assertSee($driver->name);

        $this->put(route('admin.drivers.update', $driver), $data + ['file' => UploadedFile::fake()->create('setup_v1.exe', 5)])->assertSessionHasNoErrors();
        $first = $driver->fresh()->file_path;
        $this->get($link)->assertOk()->assertDownload('Xprinter Receipt Driver Windows.exe');

        $this->put(route('admin.drivers.update', $driver), $data + ['version' => '2', 'file' => UploadedFile::fake()->create('other-name.exe', 9)])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($driver->fresh()->file_path);
        $this->get($link)->assertOk()->assertDownload('Xprinter Receipt Driver Windows.exe');
        $this->assertSame(2, $driver->fresh()->download_count);
        $this->get(route('admin.drivers.edit', $driver))->assertOk();

        // Saving without a new file keeps the current one.
        $this->put(route('admin.drivers.update', $driver), $data)->assertSessionHasNoErrors();
        Storage::disk('public')->assertExists($path = $driver->fresh()->file_path);

        // Delete only the file: the entry stays and takes a new upload.
        $this->delete(route('admin.drivers.file.destroy', $driver))->assertRedirect();
        Storage::disk('public')->assertMissing($path);
        $this->assertNull($driver->fresh()->file_path);
        $this->get($link)->assertNotFound();
        $this->put(route('admin.drivers.update', $driver), $data + ['file' => UploadedFile::fake()->create('v3.exe', 5)])->assertSessionHasNoErrors();
        $this->get($link)->assertOk()->assertDownload('Xprinter Receipt Driver Windows.exe');

        // Delete the entry: the file goes with it.
        $path = $driver->fresh()->file_path;
        $this->delete(route('admin.drivers.destroy', $driver))->assertRedirect();
        Storage::disk('public')->assertMissing($path);
        $this->assertModelMissing($driver);
    }

    public function test_validation_and_access(): void
    {
        $url = route('admin.drivers.store');
        $this->actingAs(User::factory()->create(['role' => 'client']))->post($url, [])->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->driver('Taken', 'label', ['linux']);
        $this->post($url, ['name' => 'a/b', 'kind' => 'virus', 'printer_type' => 'x', 'file' => UploadedFile::fake()->create('a.php', 1)])
            ->assertSessionHasErrors(['name', 'kind', 'printer_type', 'os', 'file']);
        $this->post($url, ['name' => 'Taken', 'kind' => 'driver', 'printer_type' => 'label', 'os' => ['linux']])->assertSessionHasErrors('name');
    }

    public function test_public_pages_show_drivers_by_printer_type_and_os(): void
    {
        $this->driver('ReceiptWin', 'receipt', ['windows']);
        $this->driver('LabelMac', 'label', ['macos']);
        $this->driver('AnyTool', 'all', ['windows'], 'utility');
        $root = Category::create(['slug' => 'receipt-printers']);
        $cat = Category::create(['slug' => 'receipt-80mm', 'parent_id' => $root->id]);
        $product = Product::create(['is_published' => true, 'category_id' => $cat->id, 'slug' => 'xp-q801k', 'model_number' => 'XP-Q801K']);

        $this->get(route('support.drivers.index'))->assertOk()->assertSee('ReceiptWin')->assertSee('LabelMac')->assertSee('AnyTool')->assertDontSee('xprintertech.com');
        $this->get(route('support.drivers.index', ['type' => 'label']))->assertSee('LabelMac')->assertSee('AnyTool')->assertDontSee('ReceiptWin');
        $this->get(route('support.drivers.index', ['os' => 'windows']))->assertSee('ReceiptWin')->assertDontSee('LabelMac');
        $this->get(route('support.drivers.index', ['q' => 'Q801']))->assertSee(route('support.drivers.show', 'xp-q801k'));

        $this->get(route('support.drivers.show', 'xp-q801k'))->assertOk()
            ->assertSeeInOrder(['id="driver"', 'ReceiptWin', 'id="utility"', 'AnyTool'], false)->assertDontSee('LabelMac');
        $this->get(route('products.show', ['category' => 'receipt-80mm', 'slug' => $product->slug]))->assertOk()
            ->assertSeeInOrder(['id="tab-files"', 'id="files"', 'AnyTool', 'ReceiptWin'], false)->assertDontSee('LabelMac')
            ->assertDontSee(route('support.drivers.show', 'xp-q801k'));
        $this->get(route('support.index'))->assertSee(route('support.drivers.index'));
    }
}
