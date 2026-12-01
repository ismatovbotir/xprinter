<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\File;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DriversTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\UiTranslationSeeder::class);
        Storage::fake('public');
    }

    private function file(string $name, array $os = [], array $attrs = []): File
    {
        Storage::disk('public')->put("downloads/{$name}.zip", 'bytes');

        return File::create($attrs + [
            'name' => $name, 'file_path' => "downloads/{$name}.zip", 'file_name' => "{$name}.zip",
            'file_size' => 2048, 'file_type' => 'zip', 'os' => $os,
        ]);
    }

    public function test_index_lists_only_models_with_files_and_filters_by_category_tab(): void
    {
        $receipt = Category::create(['slug' => 'receipt-printers']);
        $r80     = Category::create(['slug' => 'receipt-80mm', 'parent_id' => $receipt->id]);
        $label   = Category::create(['slug' => 'label-printers']);

        $q890 = Product::create(['category_id' => $r80->id, 'slug' => 'xp-q890k', 'model_number' => 'XP-Q890K']);
        $l420 = Product::create(['category_id' => $label->id, 'slug' => 'xp-420b', 'model_number' => 'XP-420B']);
        Product::create(['category_id' => $label->id, 'slug' => 'xp-nofiles', 'model_number' => 'XP-NOFILES']);

        $q890->files()->attach($this->file('pos-driver', ['windows'])->id, ['type' => 'driver', 'language' => 'en']);
        $l420->files()->attach($this->file('label-driver', ['windows'])->id, ['type' => 'driver', 'language' => 'en']);

        $this->get(route('support.drivers.index'))
            ->assertOk()
            ->assertSee('XP-Q890K')->assertSee('XP-420B')->assertDontSee('XP-NOFILES');

        // Root tab includes child categories.
        $this->get(route('support.drivers.index', ['category' => 'receipt-printers']))
            ->assertOk()->assertSee('XP-Q890K')->assertDontSee('XP-420B');

        $this->get(route('support.drivers.index', ['q' => '420']))
            ->assertOk()->assertSee('XP-420B')->assertDontSee('XP-Q890K');
    }

    public function test_model_page_groups_files_by_type_and_filters_by_os(): void
    {
        $cat = Category::create(['slug' => 'receipt-printers']);
        $p   = Product::create(['category_id' => $cat->id, 'slug' => 'xp-q890k', 'model_number' => 'XP-Q890K']);

        $p->files()->attach($this->file('Windows driver', ['windows'])->id, ['type' => 'driver', 'language' => 'en']);
        $p->files()->attach($this->file('Android SDK', ['android'])->id, ['type' => 'sdk', 'language' => 'en']);
        $p->files()->attach($this->file('User manual')->id, ['type' => 'manual', 'language' => 'ru']);

        $this->get(route('support.drivers.show', 'xp-q890k'))
            ->assertOk()
            ->assertSeeInOrder(['id="driver"', 'Windows driver', 'id="sdk"', 'Android SDK', 'id="manual"', 'User manual'], false);

        // Manual has no OS, so it stays visible under any OS filter.
        $this->get(route('support.drivers.show', ['xp-q890k', 'os' => 'android']))
            ->assertOk()
            ->assertSee('Android SDK')->assertSee('User manual')->assertDontSee('Windows driver');

        // Unknown OS value is ignored.
        $this->get(route('support.drivers.show', ['xp-q890k', 'os' => 'beos']))->assertOk()->assertSee('Windows driver');
    }

    public function test_model_without_files_shows_empty_state_and_unknown_model_404s(): void
    {
        $cat = Category::create(['slug' => 'receipt-printers']);
        Product::create(['category_id' => $cat->id, 'slug' => 'xp-58iih', 'model_number' => 'XP-58IIH']);

        $this->get(route('support.drivers.show', 'xp-58iih'))->assertOk()->assertSee('Telegram');
        $this->get(route('support.drivers.show', 'nope'))->assertNotFound();
    }

    public function test_download_counts_and_serves_file(): void
    {
        $file = $this->file('pos-driver', ['windows']);

        $this->get(route('support.drivers.download', $file))
            ->assertOk()
            ->assertDownload('pos-driver.zip');

        $this->assertSame(1, $file->fresh()->download_count);

        Storage::disk('public')->delete($file->file_path);
        $this->get(route('support.drivers.download', $file))->assertNotFound();
        $this->assertSame(1, $file->fresh()->download_count);
    }

    public function test_admin_saves_os_and_links_sdk(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $cat   = Category::create(['slug' => 'receipt-printers']);
        $p     = Product::create(['category_id' => $cat->id, 'slug' => 'xp-q890k', 'model_number' => 'XP-Q890K']);

        $this->actingAs($admin)->post(route('admin.files.store'), [
            'name' => 'POS SDK', 'os' => ['android', 'ios'], 'file' => UploadedFile::fake()->create('sdk.zip', 10),
        ])->assertRedirect(route('admin.files.index'));

        $file = File::firstWhere('name', 'POS SDK');
        $this->assertSame(['android', 'ios'], $file->os);

        $this->actingAs($admin)->post(route('admin.files.store'), [
            'name' => 'Bad', 'os' => ['beos'], 'file' => UploadedFile::fake()->create('x.zip', 10),
        ])->assertSessionHasErrors('os.0');

        $this->actingAs($admin)->post(route('admin.products.files.attach', $p), [
            'file_id' => $file->id, 'type' => 'sdk', 'language' => 'en',
        ])->assertSessionHasNoErrors();

        $this->assertSame('sdk', $p->files()->first()->pivot->type);
    }

    public function test_support_home_and_sitemap_link_to_drivers(): void
    {
        $cat = Category::create(['slug' => 'receipt-printers']);
        $p   = Product::create(['category_id' => $cat->id, 'slug' => 'xp-q890k', 'model_number' => 'XP-Q890K']);
        $p->files()->attach($this->file('pos-driver')->id, ['type' => 'driver', 'language' => 'en']);

        $this->get(route('support.index'))->assertOk()->assertSee(route('support.drivers.index'));
        $this->get(route('sitemap'))->assertOk()->assertSee(route('support.drivers.show', 'xp-q890k'));
    }
}
