<?php

namespace Tests\Feature;

use App\Livewire\Admin\ProductForm;
use App\Livewire\PartWizard;
use App\Models\Category;
use App\Models\PartRequest;
use App\Models\Product;
use App\Models\User;
use App\Notifications\PartReviewed;
use App\Notifications\PartSuggested;
use Database\Seeders\XprinterCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

/** Spare parts from the dealer's or producer's suggestion to the buyer. */
class PartFlowTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    private Product $printer;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Notification::fake();
        (new XprinterCatalogSeeder)->seedPartCategories();
        $this->printer = $this->makeProduct(['model_number' => 'XP-365B', 'slug' => 'xp-365b']);
    }

    private function sectionId(): int
    {
        return Category::where('slug', 'spare-print-heads')->value('id');
    }

    private function wizard(User $user)
    {
        return Livewire::actingAs($user)->test(PartWizard::class)
            ->call('choose', $this->sectionId())->assertSet('step', 2)
            ->set('name', 'Termogolovka')->set('article', 'HEAD-365')->set('photo', UploadedFile::fake()->image('head.jpg'))
            ->call('next')->assertHasNoErrors()->assertSet('step', 3);
    }

    private function publish(PartRequest $request, array $set = [])
    {
        $form = Livewire::actingAs($this->makeAdmin())->test(ProductForm::class, ['partRequestId' => $request->id])
            ->assertSet('nameUz', 'Termogolovka')->assertSet('fits', [(string) $this->printer->id]);
        foreach ($set as $key => $value) {
            $form->set($key, $value);
        }

        return $form->call('save')->assertHasNoErrors();
    }

    public function test_dealer_suggests_admin_publishes_and_buyer_finds_it_by_printer(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeOwnerWithCompany();
        $owner->company->startTrial();

        $wizard = $this->wizard($owner->fresh())->call('next')->assertHasErrors('fits');
        $wizard->set('fits', [(string) $this->printer->id])->call('next')->assertSet('step', 4)
            ->set('retail', '300000')->set('partner', '250000')->call('save')->assertHasNoErrors();

        $request = PartRequest::sole();
        Notification::assertSentTo($admin, PartSuggested::class);
        $this->assertSame(0, Product::where('model_number', 'HEAD-365')->count());
        $this->actingAs($owner)->get(route('marketplace.parts.index'))->assertOk()->assertSee('Termogolovka')->assertSee('Tekshirilmoqda');
        $this->actingAs($admin)->get(route('admin.parts.index'))->assertOk()->assertSee('Termogolovka');
        $this->get(route('admin.parts.review', $request))->assertOk()->assertSee('HEAD-365');

        $this->publish($request);
        $part = Product::where('model_number', 'HEAD-365')->sole();
        $this->assertSame(['approved', $part->id], [$request->fresh()->status, $request->fresh()->product_id]);
        $this->assertTrue($part->fresh()->is_published);
        $this->assertSame([$this->printer->id], $part->fits->pluck('id')->all());
        $this->assertSame(300000, $owner->company->companyProducts()->sole()->showcase_price);
        Notification::assertSentTo($owner, PartReviewed::class, fn ($n) => $n->listed);

        auth()->logout();
        $other = $this->makeProduct(['model_number' => 'XP-OTHER', 'slug' => 'xp-other']);
        $this->makeProduct(['model_number' => 'HEAD-2', 'slug' => 'head-2', 'category_id' => $this->sectionId()])->fits()->attach($other);
        $this->get(route('catalog.category', ['slug' => 'spare-parts', 'printer' => 'xp-365b']))->assertOk()
            ->assertSee('HEAD-365')->assertDontSee('HEAD-2');
    }

    public function test_price_below_the_floor_is_not_listed(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $owner->company->startTrial();
        $this->wizard($owner->fresh())->set('fits', [(string) $this->printer->id])->call('next')
            ->set('retail', '1000')->set('partner', '900')->call('save')->assertHasNoErrors();

        $this->publish(PartRequest::sole(), ['minPrice' => '200000']);
        $this->assertSame(0, $owner->company->companyProducts()->count());
        Notification::assertSentTo($owner, PartReviewed::class, fn ($n) => ! $n->listed);
    }

    public function test_dealer_before_the_free_period_sends_no_price_and_later_opens_the_price_step(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $this->wizard($owner)->set('fits', [(string) $this->printer->id])->call('save')->assertHasNoErrors();
        $this->publish(PartRequest::sole());

        $this->assertNull($owner->company->fresh()->trial_started_at);
        $part = Product::where('model_number', 'HEAD-365')->sole();
        $link = route('marketplace.assortiment.create', ['product' => $part->id]);
        $this->actingAs($owner)->get(route('marketplace.parts.index'))->assertSee($link, false);
        $this->assertMatchesRegularExpression('/value="'.$part->id.'"[^>]*checked/s', $this->get($link)->assertOk()->getContent());
    }

    public function test_producer_suggests_without_price_and_admin_can_reject(): void
    {
        $producer = $this->makeProducer();
        $this->actingAs($producer)->get(route('producer.parts.index'))->assertOk();
        $this->get(route('producer.parts.create'))->assertOk();
        $this->wizard($producer)->set('fits', [(string) $this->printer->id])->call('save')->assertHasNoErrors();

        $request = PartRequest::sole();
        $this->assertSame([null, null], [$request->company_id, $request->price_retail]);

        $this->actingAs($this->makeAdmin())->patch(route('admin.parts.reject', $request))->assertSessionHasErrors('reason');
        $this->patch(route('admin.parts.reject', $request), ['reason' => 'Takror'])->assertRedirect();
        $this->actingAs($producer)->get(route('producer.parts.index'))->assertSee('Rad etildi')->assertSee('Takror');
        Notification::assertSentTo($producer, PartReviewed::class);
    }

    public function test_who_may_not_add_parts(): void
    {
        $company = $this->makeCompany();
        $operator = $this->makeUser('user', $company, ['permissions' => ['view_leads']]);
        $this->actingAs($operator)->get(route('marketplace.parts.create'))->assertForbidden();

        foreach ([$operator, $this->makeUser('client'), $this->makeOwnerWithCompany(['status' => 'pending'])] as $user) {
            Livewire::actingAs($user)->test(PartWizard::class)->assertForbidden();
        }
        $this->wizardRejectsPrinterSection();
    }

    private function wizardRejectsPrinterSection(): void
    {
        Livewire::actingAs($this->makeOwnerWithCompany())->test(PartWizard::class)
            ->call('choose', $this->printer->category_id)->assertHasErrors('categoryId')->assertSet('step', 1);
    }
}
