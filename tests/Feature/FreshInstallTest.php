<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Parameter;
use App\Models\Product;
use App\Models\ProductUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** An empty database after `migrate --seed`: everything the platform needs comes from the seeders, not from migrations. */
class FreshInstallTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeders_fill_an_empty_database(): void
    {
        Storage::fake('public');
        Http::fake(['*' => Http::response('', 404)]);   // no factory photos in tests

        config(['services.telegram.chat_id' => '-100200300']);   // a group
        $this->seed();
        $admin = \App\Models\User::where('role', 'admin')->sole();
        $this->assertNull($admin->telegram_chat_id);
        config(['services.telegram.chat_id' => '555001']);

        $this->assertGreaterThanOrEqual(154, Product::count());
        $this->assertCount(9, Category::partIds());

        // A model from a leaflet: its own photos and all interface versions.
        $q807k = Product::where('slug', 'xp-q807k')->sole();
        $this->assertSame(6, $q807k->photos()->count());
        Storage::disk('public')->assertExists($q807k->photo);
        $this->assertCount(8, $q807k->parameterValues()->where('parameter_id', $q807k->versionParameters()->sole()->id)->get());
        $this->assertSame(2, Parameter::where('is_tag', true)->count());
        $adjuster = Parameter::whereHas('translations', fn ($q) => $q->where('name', 'Paper adjuster'))->sole();   // for 80 mm receipt printers only
        $this->assertSame(['receipt-80mm'], Category::whereHas('parameters', fn ($q) => $q->where('parameters.id', $adjuster->id))->pluck('slug')->all());
        $this->assertTrue(\App\Models\CategoryParameter::where('parameter_id', $adjuster->id)->sole()->is_variant);   // the seller ticks it
        $this->assertSame(['box', 'pallet'], \App\Models\Unit::orderBy('id')->pluck('code')->all());
        $this->assertSame(24, Product::where('slug', 'xp-mp10-b')->sole()->units()->sole()->quantity);
        $this->get(route('home'))->assertOk()->assertSee(__('front.parts_title'));

        // Everything is a draft until the super admin publishes it.
        $this->assertSame(0, Product::published()->count());
        Product::query()->update(['is_published' => true]);
        Product::forgetPublicCaches();

        // Linerless: a filter in label sections, ticked models only, none where it would not narrow the list.
        $linerless = Parameter::whereHas('translations', fn ($q) => $q->where('name', 'Linerless printing'))->sole();
        $name = 'Tagliksiz etiketka (linerless)';
        foreach (['label-printers', 'label-3inch'] as $slug) {
            $this->get(route('catalog.category', $slug))->assertOk()->assertSee($name);
            $products = $this->get(route('catalog.category', ['slug' => $slug, 'has' => [$linerless->id]]))->assertOk()->viewData('products');
            $this->assertEqualsCanonicalizing(['XP-Q302F', 'XP-Q303F'], $products->pluck('model_number')->all());
        }
        foreach (['linerless-printers', 'label-4inch', 'receipt-printers', 'wristband-printers'] as $slug) {
            $this->get(route('catalog.category', $slug))->assertOk()->assertDontSee($name);
        }
        $this->get(route('catalog.category', ['slug' => 'label-printers', 'has' => 'abc']))->assertOk();
        $this->get(route('products.show', ['linerless-printers', 'xp-q302f']))->assertOk()->assertSee($name);

        // Kitchen printers: a filter in receipt sections.
        $kitchen = \App\Models\ParameterValue::whereHas('translations', fn ($q) => $q->where('name', 'For kitchens'))->sole();
        foreach (['receipt-printers', 'receipt-80mm'] as $slug) {
            $this->get(route('catalog.category', $slug))->assertOk()->assertSee('Oshxona uchun');
            $products = $this->get(route('catalog.category', ['slug' => $slug, 'has' => ["v{$kitchen->id}"]]))->assertOk()->viewData('products');
            $this->assertEqualsCanonicalizing(['XP-D300M', 'XP-Q80K', 'XP-T300L'], $products->pluck('model_number')->all());
        }
        $this->get(route('catalog.category', 'label-printers'))->assertOk()->assertDontSee('Oshxona uchun');

        // Two places of work: a model for either of them.
        $outside = $kitchen->parameter->values()->create();
        Product::where('model_number', 'XP-T80A')->sole()->parameterValues()->attach($outside->id);
        $this->assertCount(4, $this->get(route('catalog.category', ['slug' => 'receipt-80mm', 'has' => ["v{$kitchen->id}", "v{$outside->id}"]]))->viewData('products'));

        $extra = Product::where('slug', 'xp-q304f')->sole();
        $extra->parameterValues()->attach($linerless->yesValueId());

        $this->assertSame('receipt', Category::where('slug', 'receipt-printers')->value('icon'));
        $this->assertSame(0, Parameter::whereNull('icon')->count());

        $units = ProductUnit::count();
        $this->seed();
        $this->assertSame($units, ProductUnit::count());
        $this->assertSame(6, $q807k->photos()->count());
        $this->assertSame('555001', $admin->fresh()->telegram_chat_id);
        $this->assertSame(1, $extra->parameterValues()->where('parameter_id', $linerless->id)->count());   // the admin's "Yes" is kept
        $this->assertSame(1, Parameter::whereHas('translations', fn ($q) => $q->where('name', 'Linerless printing'))->count());
    }
}
