<?php

namespace Tests\Feature;

use App\Livewire\ServiceRequestForm;
use App\Models\Address;
use App\Models\City;
use App\Models\Company;
use App\Models\ProductSerial;
use App\Models\Region;
use App\Models\ServiceRequest;
use App\Notifications\NewServiceRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class ServiceRequestTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Storage::fake('local');
        Http::fake();
    }

    private function companyIn(City $city, array $types, array $attrs = []): Company
    {
        $company = $this->makeCompany($attrs + ['types' => $types]);
        Address::create(['company_id' => $company->id, 'city_id' => $city->id, 'name' => 'Office']);
        $this->makeUser('owner', $company);

        return $company;
    }

    private function fill($form, array $overrides = [])
    {
        foreach ($overrides + ['problem' => "Bo'sh chek chiqaryapti, qog'oz to'g'ri qo'yilgan", 'name' => 'Aziz', 'phone' => '90 123 45 67'] as $k => $v) {
            $form->set($k, $v);
        }

        return $form;
    }

    public function test_request_without_serial_goes_only_to_service_centers_in_region(): void
    {
        $city = $this->makeCity();
        $product = $this->makeProduct(['slug' => 'xp-q890k']);
        $center = $this->companyIn($city, ['service'], ['brand' => 'Fix Center']);
        $shop = $this->companyIn($city, ['retail'], ['brand' => 'Just Shop']);
        $farCity = City::create(['region_id' => Region::create(['country_id' => $city->region->country_id])->id]);
        $far = $this->companyIn($farCity, ['service']);

        $form = Livewire::test(ServiceRequestForm::class, ['model' => 'xp-q890k'])
            ->assertSet('productId', (string) $product->id);
        $this->fill($form, ['regionId' => (string) $city->region_id])
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('centers', 1)
            ->assertSet('code', fn ($c) => str_starts_with($c, 'S-'));

        $req = ServiceRequest::sole();
        $this->assertNull($req->serial);
        $this->assertSame('+998901234567', $req->phone);
        $this->assertSame($product->id, $req->product_id);

        Notification::assertSentTo($center->users->first(), NewServiceRequest::class);
        Notification::assertNotSentTo($shop->users->first(), NewServiceRequest::class);
        Notification::assertNotSentTo($far->users->first(), NewServiceRequest::class);
    }

    public function test_serial_is_normalized_and_matched_with_producer_import(): void
    {
        $city = $this->makeCity();
        $product = $this->makeProduct();
        ProductSerial::create(['product_id' => $product->id, 'serial_number' => 'XP2311ABC', 'status' => 'available']);

        $this->fill(Livewire::test(ServiceRequestForm::class), [
            'productId' => (string) $product->id, 'serial' => ' xp 2311 abc ', 'regionId' => (string) $city->region_id,
        ])->call('submit')->assertHasNoErrors();

        $req = ServiceRequest::sole();
        $this->assertSame('XP2311ABC', $req->serial);
        $this->assertTrue($req->serial_known);
    }

    public function test_other_model_needs_a_name_and_receipt_is_stored_privately(): void
    {
        $city = $this->makeCity();

        $form = $this->fill(Livewire::test(ServiceRequestForm::class), ['productId' => 'other', 'regionId' => (string) $city->region_id]);
        $form->call('submit')->assertHasErrors('modelText');

        $form->set('modelText', 'XP-80C')
            ->set('receipt', UploadedFile::fake()->image('chek.jpg'))
            ->set('purchaseDate', now()->subMonths(3)->toDateString())
            ->set('boughtFrom', 'other')->set('boughtFromText', 'Malika bozori')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('centers', 0); // no center in region: admin is alerted

        $req = ServiceRequest::sole();
        $this->assertSame('XP-80C', $req->model_text);
        $this->assertSame('Malika bozori', $req->bought_from_text);
        Storage::disk('local')->assertExists($req->receipt_path);
        $this->assertFalse(str_starts_with($req->receipt_path, 'public'));
    }

    public function test_validation_rejects_bad_phone_short_problem_and_future_date(): void
    {
        $city = $this->makeCity();
        $this->fill(Livewire::test(ServiceRequestForm::class), [
            'productId' => 'other', 'modelText' => 'X', 'regionId' => (string) $city->region_id,
            'problem' => 'buzuq', 'purchaseDate' => now()->addDay()->toDateString(),
        ])->call('submit')->assertHasErrors(['problem', 'purchaseDate']);

        $this->fill(Livewire::test(ServiceRequestForm::class), [
            'productId' => 'other', 'modelText' => 'X', 'regionId' => (string) $city->region_id, 'phone' => '555',
        ])->call('submit')->assertHasErrors('phone');

        $this->assertSame(0, ServiceRequest::count());
    }

    public function test_first_center_to_accept_wins_and_contacts_stay_hidden_until_then(): void
    {
        $city = $this->makeCity();
        $a = $this->companyIn($city, ['service', 'retail']);
        $b = $this->companyIn($city, ['service']);
        $req = ServiceRequest::create([
            'region_id' => $city->region_id, 'name' => 'Aziz', 'phone' => '+998901234567',
            'problem' => 'Qizil chiroq yonadi', 'receipt_path' => 'service-receipts/r.jpg',
        ]);
        Storage::disk('local')->put('service-receipts/r.jpg', 'img');

        $ownerA = $a->users->first();
        $ownerB = $b->users->first();

        $this->actingAs($ownerA)->get(route('marketplace.service.index'))->assertOk()->assertSee($req->code);
        $this->actingAs($ownerA)->get(route('marketplace.service.show', $req))->assertOk()->assertDontSee('+998901234567');
        $this->actingAs($ownerA)->get(route('marketplace.service.receipt', $req))->assertNotFound();

        $this->actingAs($ownerA)->post(route('marketplace.service.accept', $req))->assertRedirect(route('marketplace.service.show', $req));
        $this->actingAs($ownerB)->post(route('marketplace.service.accept', $req))->assertSessionHas('error');

        $req->refresh();
        $this->assertSame($a->id, $req->company_id);
        $this->assertSame('received', $req->status);

        $this->actingAs($ownerA)->get(route('marketplace.service.show', $req))->assertSee('+998901234567');
        $this->actingAs($ownerA)->get(route('marketplace.service.receipt', $req))->assertOk();
        $this->actingAs($ownerB)->get(route('marketplace.service.show', $req))->assertNotFound();
        $this->actingAs($ownerB)->get(route('marketplace.service.receipt', $req))->assertNotFound();

        $this->actingAs($ownerA)->patch(route('marketplace.service.update', $req), [
            'status' => 'returned', 'warranty' => 'yes', 'center_note' => 'Termobosh almashtirildi',
        ])->assertRedirect();
        $req->refresh();
        $this->assertSame('returned', $req->status);
        $this->assertSame('yes', $req->warranty);
        $this->assertNotNull($req->closed_at);
    }

    public function test_only_service_centers_with_permission_see_the_inbox(): void
    {
        $shop = $this->makeOwnerWithCompany(['types' => ['retail']]);
        $this->actingAs($shop)->get(route('marketplace.service.index'))->assertForbidden();

        $center = $this->makeCompany(['types' => ['service']]);
        $clerk = $this->makeUser('user', $center, ['permissions' => ['manage_prices']]);
        $tech = $this->makeUser('user', $center, ['permissions' => ['manage_service']]);
        $this->actingAs($clerk)->get(route('marketplace.service.index'))->assertForbidden();
        $this->actingAs($tech)->get(route('marketplace.service.index'))->assertOk();
    }

    public function test_public_page_and_admin_list(): void
    {
        $product = $this->makeProduct(['slug' => 'xp-365b']);
        $this->get(route('support.service', ['model' => 'xp-365b']))->assertOk()->assertSeeLivewire(ServiceRequestForm::class);
        $this->get(route('products.show', [$product->category->slug, $product->slug]))
            ->assertOk()->assertSee(route('support.service', ['model' => 'xp-365b']), false);

        ServiceRequest::create(['name' => 'Aziz', 'phone' => '+998901234567', 'problem' => 'Ishlamayapti']);
        $this->actingAs($this->makeAdmin())->get(route('admin.service.index'))->assertOk()->assertSee('+998901234567');
    }

    public function test_setup_request_from_the_home_page_reaches_the_center_without_repair_details(): void
    {
        $city = $this->makeCity();
        $product = $this->makeProduct();
        $center = $this->companyIn($city, ['service']);
        $this->get(route('home'))->assertOk()->assertSeeLivewire(ServiceRequestForm::class);

        $form = Livewire::test(ServiceRequestForm::class, ['compact' => true])->assertDontSeeHtml('id="sr-serial"');
        $this->fill($form, ['productId' => (string) $product->id, 'regionId' => (string) $city->region_id, 'serial' => 'XP1', 'kind' => 'setup'])
            ->call('submit')->assertHasNoErrors();

        $req = ServiceRequest::sole();
        $this->assertSame('setup', $req->kind);
        $this->assertNull($req->serial);
        Notification::assertSentTo($center->users->first(), NewServiceRequest::class,
            fn ($n) => str_contains($n->toTelegram($center->users->first()), __('services.kinds.setup')));
        $this->actingAs($center->users->first())->get(route('marketplace.service.index'))->assertSee(__('services.kinds.setup'));
        $this->get(route('marketplace.service.show', $req))->assertOk()->assertSee(__('services.kinds.setup'))->assertDontSee(__('cabinet.receipt'));
        $this->actingAs($this->makeAdmin())->get(route('admin.service.index'))->assertOk()->assertSee(ServiceRequest::KINDS['setup']);
    }

    public function test_unknown_kind_of_service_is_refused(): void
    {
        $this->get(route('support.service', ['kind' => 'nonsense']))->assertOk();
        $this->fill(Livewire::test(ServiceRequestForm::class), ['productId' => (string) $this->makeProduct()->id, 'regionId' => (string) $this->makeCity()->region_id, 'kind' => 'nonsense'])
            ->call('submit')->assertHasErrors('kind');
    }
}
