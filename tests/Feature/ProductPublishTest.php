<?php

namespace Tests\Feature;

use App\Livewire\Admin\ProductForm;
use App\Livewire\ServiceRequestForm;
use App\Models\Category;
use App\Models\CompanyProduct;
use App\Models\Product;
use App\Services\Chatbot\KnowledgeBase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class ProductPublishTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    private function draft(array $attrs = []): Product
    {
        return $this->makeProduct($attrs + ['slug' => 'xp-secret', 'model_number' => 'XP-SECRET', 'is_published' => false]);
    }

    public function test_new_product_is_a_draft_by_default(): void
    {
        $category = Category::create(['slug' => 'receipt']);
        $p = Product::create(['category_id' => $category->id, 'slug' => 'a', 'model_number' => 'A']);

        $this->assertFalse($p->is_published);
        $this->assertFalse($p->fresh()->is_published);
    }

    public function test_draft_is_nowhere_on_the_public_site(): void
    {
        $this->makeProduct(['slug' => 'xp-open', 'model_number' => 'XP-OPEN']);
        $draft = $this->draft();
        $seller = $this->makeCompany(['slug' => 'seller', 'trial_started_at' => now()]);
        CompanyProduct::create(['company_id' => $seller->id, 'product_id' => $draft->id, 'is_available' => true]);

        foreach (['/', '/catalog', '/catalog/receipt', '/catalog?search=XP-', '/api/v1/catalog.json', '/sitemap.xml', '/partners/seller', '/support/drivers?q=XP-'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('XP-SECRET')->assertDontSee('xp-secret');
        }
        $this->get('/catalog/receipt/xp-open')->assertOk()->assertDontSee('XP-SECRET');
        $this->get('/catalog/receipt/xp-secret')->assertNotFound();
        $this->get(route('products.datasheet', ['receipt', 'xp-secret']))->assertNotFound();
        $this->get('/support/drivers/xp-secret')->assertNotFound();

        $this->assertSame(['XP-OPEN'], array_column(app(KnowledgeBase::class)->products('uz'), 'model'));
        $this->assertSame(1, Category::tree()->firstWhere('slug', 'receipt')->products_count);
        Livewire::test(ServiceRequestForm::class)->assertSee('XP-OPEN')->assertDontSee('XP-SECRET');
    }

    public function test_only_the_admin_previews_a_draft(): void
    {
        $this->draft();

        $this->actingAs($this->makeOwnerWithCompany())->get('/catalog/receipt/xp-secret')->assertNotFound();
        $this->actingAs($this->makeAdmin())->get('/catalog/receipt/xp-secret')->assertOk()->assertSee('Qoralama')->assertSee('noindex, nofollow');
        $this->assertDatabaseCount('page_views', 0);
    }

    public function test_dealer_cannot_pick_a_draft_but_keeps_a_listed_one(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $draft = $this->draft();

        $this->actingAs($owner)->get(route('marketplace.assortiment.create'))->assertOk()->assertDontSee('XP-SECRET');
        $this->post(route('marketplace.assortiment.store'), ['product_id' => $draft->id, 'price_retail' => 10, 'price_wholesale' => 9, 'currency' => 'uzs', 'subscription_accepted' => 1])
            ->assertSessionHasErrors('product_id');

        CompanyProduct::create(['company_id' => $owner->company_id, 'product_id' => $draft->id, 'is_available' => true]);
        $this->get(route('marketplace.assortiment.index'))->assertOk()->assertSee('XP-SECRET')->assertSee(__('cabinet.product_hidden'));
    }

    public function test_only_the_admin_publishes_and_caches_follow(): void
    {
        $p = $this->draft();
        $this->get('/api/v1/catalog.json')->assertDontSee('XP-SECRET');
        $url = route('admin.products.publish', $p);

        foreach ([$this->makeOwnerWithCompany(), $this->makeProducer()] as $user) {
            $this->actingAs($user)->patch($url, ['published' => 1])->assertForbidden();
        }
        $this->assertFalse($p->fresh()->is_published);

        $this->actingAs($this->makeAdmin())->patch($url, ['published' => 1])->assertRedirect();
        $this->assertTrue($p->fresh()->is_published);
        $this->get('/api/v1/catalog.json')->assertSee('XP-SECRET');
        $this->get('/')->assertSee('XP-SECRET');

        $this->patchJson($url, ['published' => 0])->assertOk()->assertExactJson(['published' => false, 'drafts' => 1]);
        foreach (['/', '/api/v1/catalog.json', '/sitemap.xml'] as $page) {
            $this->get($page)->assertDontSee('XP-SECRET')->assertDontSee('xp-secret');
        }
        $this->assertDatabaseHas('activity_log', ['log_name' => 'products', 'description' => 'unpublished']);

        $this->get(route('admin.products.index', ['status' => 'draft']))->assertSee('XP-SECRET')->assertSee('<span data-draft-count>1</span>', false)->assertSee('role="switch"', false);
        $this->get(route('admin.products.index', ['status' => 'published']))->assertDontSee('XP-SECRET');
    }

    public function test_product_form_saves_draft_unless_ticked(): void
    {
        Storage::fake('public');
        $this->actingAs($this->makeAdmin());
        $category = Category::firstOrCreate(['slug' => 'receipt']);
        $paths = array_map(fn ($i) => tap("products/p{$i}.png", fn ($p) => Storage::disk('public')->put($p, 'x')), range(1, 4));

        Livewire::test(ProductForm::class)->assertSet('isPublished', false)
            ->set('categoryId', (string) $category->id)->set('modelNumber', 'XP-N')->set('slug', 'xp-n')
            ->set('nameUz', 'a')->set('nameRu', 'b')->set('nameEn', 'c')
            ->call('addPickedPhotos', paths: $paths)->call('save')->assertHasNoErrors();
        $p = Product::firstWhere('slug', 'xp-n');
        $this->assertFalse($p->is_published);

        Livewire::test(ProductForm::class, ['product' => $p])->set('isPublished', true)->call('save')->assertHasNoErrors();
        $this->assertTrue($p->fresh()->is_published);
        Livewire::test(ProductForm::class, ['product' => $p->fresh()])->assertSet('isPublished', true);
    }
}
