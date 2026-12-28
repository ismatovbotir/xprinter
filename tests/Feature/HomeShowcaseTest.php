<?php

namespace Tests\Feature;

use App\Models\Banner;
use App\Models\Category;
use App\Models\HomeContent;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class HomeShowcaseTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    private function product(string $model, Category $cat): Product
    {
        $p = Product::create(['is_published' => true, 'category_id' => $cat->id, 'slug' => strtolower($model), 'model_number' => $model]);
        $p->translations()->create(['lang' => 'uz', 'name' => "Printer {$model}", 'description' => '']);

        return $p;
    }

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_defaults_are_used_until_admin_picks(): void
    {
        $cat = Category::create(['slug' => 'label-printers']);
        $cat->translations()->create(['lang' => 'uz', 'name' => 'Etiketka printerlar']);
        $this->product('XP-365B', $cat);

        $this->get('/')->assertOk()
            ->assertSee('data-hero-shelf', false)
            ->assertSee('XP-365B');
    }

    public function test_admin_picks_hero_and_scenario_products(): void
    {
        $cat = Category::create(['slug' => 'receipt-printers']);
        $a = $this->product('XP-T80A', $cat);
        $b = $this->product('XP-K200L', $cat);
        $c = $this->product('XP-58IIT', $cat);

        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.homepage.edit'))->assertOk()->assertSee('Bosh banner ostidagi modellar');

        $this->actingAs($admin)->put(route('admin.homepage.update'), [
            'hero_products'     => [$b->id, '', $a->id, $b->id],
            'scenario_products' => ['cafe' => [$c->id, '', '']],
        ])->assertRedirect(route('admin.homepage.edit'));

        $content = HomeContent::query()->find(1);
        $this->assertSame([$b->id, $a->id], $content->hero_products);
        $this->assertSame([$c->id], $content->scenario_products['cafe']);
        $this->assertSame([], $content->scenario_products['shop']);

        $html = $this->get('/')->assertOk()->getContent();
        preg_match('/data-hero-shelf.*?<\/ul>/s', $html, $shelf);
        $this->assertLessThan(strpos($shelf[0], 'XP-T80A'), strpos($shelf[0], 'XP-K200L'));
        $this->assertStringContainsString('XP-58IIT →</a>', $html);
    }

    public function test_rejects_unknown_product_ids(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->put(route('admin.homepage.update'), ['hero_products' => [999]])
            ->assertSessionHasErrors('hero_products.0');
    }

    public function test_banners_and_dealers_with_territories_are_on_the_home_page(): void
    {
        Banner::create(['title' => 'Yangi yil aksiyasi', 'button_text' => 'Batafsil', 'button_link' => '/catalog?x=1', 'is_active' => true]);
        Banner::create(['title' => 'Yomon havola', 'button_text' => 'Bosing', 'button_link' => 'javascript:alert(1)', 'is_active' => true]);
        Banner::create(['title' => 'Yashirin banner', 'is_active' => false]);
        $this->get('/')->assertOk()->assertSee('Yangi yil aksiyasi')->assertSee('/catalog?x=1')->assertSee('Yomon havola')
            ->assertDontSee('javascript:alert')->assertDontSee('Yashirin banner')->assertDontSee('id="dealers"', false);

        $city = $this->makeCity();
        $dealer = $this->makeCompany(['brand' => 'Print Pro']);
        $dealer->addresses()->create(['name' => 'Ofis', 'city_id' => $city->id]);
        $this->makeCompany(['brand' => 'Kutayotgan', 'status' => 'pending']);
        $this->get('/')->assertSeeInOrder(['id="dealers"', route('partners.index', ['region' => $city->region_id]), 'Print Pro'], false)->assertDontSee('Kutayotgan');
    }

    public function test_models_on_sale_with_a_real_photo_come_first(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/real.webp', str_repeat('x', 9000));
        Storage::disk('public')->put('products/stub.png', str_repeat('x', 2600));
        $cat = Category::create(['slug' => 'label-printers']);
        $dealer = $this->makeCompany();
        foreach (['XP-REAL' => 'products/real.webp', 'XP-STUB' => 'products/stub.png', 'XP-GONE' => 'products/gone.png', 'XP-UNSOLD' => 'products/real.webp'] as $model => $photo) {
            $product = $this->product($model, $cat);
            $product->update(['photo' => $photo]);
            if ($model !== 'XP-UNSOLD') {
                $dealer->companyProducts()->create(['product_id' => $product->id, 'is_available' => true]);
            }
        }
        // Without the photo rule the model with the most dealers would lead.
        $this->makeCompany()->companyProducts()->create(['product_id' => Product::where('model_number', 'XP-STUB')->value('id'), 'is_available' => true]);

        $featured = $this->get('/')->assertOk()->viewData('featured')->pluck('model_number')->all();
        $this->assertSame(['XP-REAL', 'XP-STUB', 'XP-GONE'], $featured);
    }
}
