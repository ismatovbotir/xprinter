<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\XprinterCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class MasterCatalogTest extends TestCase
{
    use RefreshDatabase, MakesCompanies;

    private function tree(): array
    {
        $root  = Category::create(['slug' => 'receipt-printers']);
        $child = Category::create(['slug' => 'receipt-80mm', 'parent_id' => $root->id]);
        $other = Category::create(['slug' => 'cloud-printers']);
        foreach ([[$root, 'Chek printerlar'], [$child, '80 mm seriya'], [$other, 'Bulutli printerlar']] as [$c, $name]) {
            $c->translations()->create(['lang' => 'uz', 'name' => $name]);
        }

        return [$root, $child, $other];
    }

    public function test_parent_category_lists_products_of_its_children_and_extra_listings(): void
    {
        [$root, $child, $other] = $this->tree();
        $inChild = $this->makeProduct(['category_id' => $child->id, 'model_number' => 'XP-CHILD']);
        $listed  = $this->makeProduct(['category_id' => $other->id, 'model_number' => 'XP-LISTED']);
        $listed->categories()->attach($child->id);
        $this->makeProduct(['category_id' => $other->id, 'model_number' => 'XP-ELSEWHERE']);

        $this->get(route('catalog.category', $root->slug))
            ->assertOk()->assertSee('XP-CHILD')->assertSee('XP-LISTED')->assertDontSee('XP-ELSEWHERE');

        $tree = Category::tree();
        $this->assertSame(2, $tree->firstWhere('id', $root->id)->products_count);
        $this->assertSame(2, $tree->firstWhere('id', $other->id)->products_count);
        $this->assertCount(1, $tree->firstWhere('id', $root->id)->children);
    }

    public function test_feed_returns_categories_and_products_with_etag(): void
    {
        [, $child] = $this->tree();
        $product = $this->makeProduct(['category_id' => $child->id, 'model_number' => 'XP-FEED',
            'video_url' => 'https://www.youtube.com/watch?v=abcdefgh', 'specs' => ['Resolution' => '203 DPI']]);
        $product->translations()->create(['lang' => 'ru', 'name' => 'Принтер XP-FEED']);

        $response = $this->get('/api/v1/catalog.json')
            ->assertOk()
            ->assertHeader('Access-Control-Allow-Origin', '*')
            ->assertJsonPath('version', 1)
            ->assertJsonPath('products.0.model', 'XP-FEED')
            ->assertJsonPath('products.0.category', 'receipt-80mm')
            ->assertJsonPath('products.0.name.ru', 'Принтер XP-FEED')
            ->assertJsonPath('products.0.specs.Resolution', '203 DPI')
            ->assertJsonPath('products.0.video_url', 'https://www.youtube.com/watch?v=abcdefgh')
            ->assertJsonMissingPath('products.0.min_price');
        // 3 from tree() + the default category makeProduct() creates.
        $this->assertCount(4, $response->json('categories'));

        $this->get('/api/v1/catalog.json', ['If-None-Match' => $response->headers->get('ETag')])->assertStatus(304);
        $this->get('/api/v1/categories.json')->assertOk()->assertJsonCount(4, 'categories');
    }

    public function test_feed_cache_is_rebuilt_after_a_catalog_change(): void
    {
        [, $child] = $this->tree();
        $product = $this->makeProduct(['category_id' => $child->id, 'model_number' => 'XP-OLD']);

        $this->get('/api/v1/catalog.json')->assertJsonPath('products.0.model', 'XP-OLD');
        $product->update(['model_number' => 'XP-NEW']);
        $this->get('/api/v1/catalog.json')->assertJsonPath('products.0.model', 'XP-NEW');
    }

    public function test_product_page_shows_video_preview_and_full_specs(): void
    {
        [, $child] = $this->tree();
        $product = $this->makeProduct(['category_id' => $child->id,
            'video_url' => 'https://www.youtube.com/watch?v=81YyxWBw_40', 'specs' => ['Cutter life' => '1.5 million cuts']]);

        $this->get(route('products.show', [$child->slug, $product->slug]))
            ->assertOk()
            ->assertSee('data-yt="81YyxWBw_40"', false)
            ->assertSee('1.5 million cuts');
    }

    public function test_color_seeder_adds_the_main_colors_once_and_keeps_others(): void
    {
        $this->seed(\Database\Seeders\TagSeeder::class);
        $color = \App\Models\Parameter::whereHas('translations', fn ($q) => $q->where('name', 'Color'))->sole();
        $color->values()->create()->translations()->create(['lang' => 'uz', 'name' => 'Qizil']);
        $this->seed(\Database\Seeders\TagSeeder::class);

        $this->assertSame(2, \App\Models\Parameter::count());   // color and the paper adjuster
        $names = $color->values()->with('translations')->get()->map(fn ($v) => $v->translations->firstWhere('lang', 'uz')->name);
        $this->assertSame(['Oq', 'Kulrang', 'Qora', 'Qizil'], $names->all());
    }

    public function test_dealer_tags_one_listing_with_several_colors_and_the_buyer_sees_them(): void
    {
        $product = $this->makeProduct();
        (new \Database\Seeders\XprinterCatalogSeeder)->seedPartCategories();
        $this->seed(\Database\Seeders\TagSeeder::class);
        $color = \App\Models\Parameter::whereHas('translations', fn ($q) => $q->where('name', 'Color'))->sole();
        $this->assertFalse(Category::whereIn('id', Category::partIds())->whereHas('parameters')->exists());
        $black = $color->values()->get()->last();
        $foreign = \App\Models\Parameter::create(['type' => 'string'])->values()->create();
        $owner = $this->makeOwnerWithCompany(['trial_started_at' => now()]);
        $add = fn (array $values) => $this->actingAs($owner)->post(route('marketplace.assortiment.store'), [
            'product_id' => $product->id, 'price_retail' => 100000, 'price_wholesale' => 90000, 'currency' => 'uzs', 'is_available' => 1, 'variant_values' => $values,
        ]);

        $white = $color->values()->first();
        $add([$color->id => [$foreign->id]])->assertSessionHasErrors("variant_values.{$color->id}");
        $add([$color->id => [$white->id, $black->id]])->assertSessionHasNoErrors();
        $listing = \App\Models\CompanyProduct::sole();
        $this->get(route('products.show', [$product->category->slug, $product->slug]))->assertOk()->assertSee('Rang: Oq, Qora');

        // A color is only a tag: it may be left out.
        $this->get(route('marketplace.assortiment.edit', $listing))->assertOk()->assertSee('Kulrang');
        $this->put(route('marketplace.assortiment.update', $listing), ['price_retail' => 100000, 'price_wholesale' => 90000, 'currency' => 'uzs', 'is_available' => 1])->assertSessionHasNoErrors();
        $this->assertSame(0, $listing->variantValues()->count());

        // Other options still need exactly one value.
        $color->update(['is_tag' => false]);
        $this->put(route('marketplace.assortiment.update', $listing), ['price_retail' => 100000, 'price_wholesale' => 90000, 'currency' => 'uzs'])->assertSessionHasErrors("variant_values.{$color->id}");
    }

    public function test_master_catalog_seeder_builds_tree_and_products(): void
    {
        putenv('SEED_DOWNLOAD_IMAGES=false');
        Storage::fake('public');

        $this->seed(CatalogSeeder::class);
        $this->seed(XprinterCatalogSeeder::class);
        $this->assertSame(0, Product::published()->count(), 'the admin publishes');
        Product::where('model_number', 'XP-Q890K')->sole()->update(['is_published' => true]);
        $this->seed(CatalogSeeder::class);
        $this->seed(XprinterCatalogSeeder::class);   // idempotent
        $this->assertSame(1, Product::published()->count());

        $this->assertSame(10, Category::whereNull('parent_id')->count());
        $this->assertSame('label-printers', Category::where('slug', 'wristband-printers')->first()->parent->slug);

        $q890k = Product::where('model_number', 'XP-Q890K')->firstOrFail();
        $this->assertSame('receipt-80mm', $q890k->category->slug);
        $this->assertNotNull($q890k->source_url);
        $this->assertNotEmpty($q890k->specs);
        $this->assertSame(1, Product::where('model_number', 'XP-Q890K')->count());

        // Hand-written products that the factory site doesn't list move into a subcategory.
        $this->assertSame('receipt-58mm', Product::where('model_number', 'XP-58IIH')->first()->category->slug);
        $this->assertGreaterThan(150, Product::count());

        putenv('SEED_DOWNLOAD_IMAGES');
    }
}
