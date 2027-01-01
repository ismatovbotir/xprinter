<?php

namespace Tests\Feature;

use App\Livewire\LeadForm;
use App\Models\Address;
use App\Models\City;
use App\Models\Company;
use App\Models\CompanyProduct;
use App\Models\Lead;
use App\Models\Region;
use App\Models\User;
use App\Notifications\NewLead;
use App\Notifications\RegionLeadAvailable;
use App\Services\Leads;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

/** Each location is its own row for the buyer; an employee of a location gets and sees only its requests. */
class EmployeeLocationTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    private Company $company;

    private User $owner;

    private Address $north;

    private Address $south;

    private User $atNorth;

    private User $atSouth;

    private User $everywhere;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();

        $city = $this->makeCity();
        $far = City::create(['region_id' => Region::create(['country_id' => $city->region->country_id])->id]);
        $this->company = $this->makeCompany(['brand' => 'Two Shops']);
        $this->owner = $this->makeUser('owner', $this->company);
        $this->north = Address::create(['company_id' => $this->company->id, 'city_id' => $city->id, 'name' => 'Shimoliy filial']);
        $this->south = Address::create(['company_id' => $this->company->id, 'city_id' => $far->id, 'name' => 'Janubiy filial']);
        $this->atNorth = $this->makeUser('user', $this->company, ['address_id' => $this->north->id, 'permissions' => ['view_leads']]);
        $this->atSouth = $this->makeUser('user', $this->company, ['address_id' => $this->south->id, 'permissions' => ['view_leads']]);
        $this->everywhere = $this->makeUser('user', $this->company, ['permissions' => ['view_leads']]);
    }

    private function send(array $data = []): Lead
    {
        return app(Leads::class)->create($data + [
            'type' => 'dealer', 'source' => 'partner_page', 'company_id' => $this->company->id,
            'name' => 'Aziz', 'phone' => '+998901234567',
        ]);
    }

    public function test_product_page_has_a_row_for_each_location_and_the_buyer_chooses_the_shop(): void
    {
        $product = $this->makeProduct();
        $item = CompanyProduct::create(['company_id' => $this->company->id, 'product_id' => $product->id, 'is_available' => true]);
        $item->prices()->create(['type' => 'retail', 'value' => 1000000, 'currency' => 'uzs']);

        $html = $this->get(route('products.show', [$product->category->slug, $product->slug]))->assertOk()
            ->assertSee('Shimoliy filial')->assertSee('Janubiy filial')->assertSee('id="offers-sort"', false)->getContent();
        $this->assertSame(2, substr_count($html, 'data-available='));

        $form = Livewire::test(LeadForm::class, ['productId' => $product->id, 'dealers' => [$this->company->id => 'Two Shops']])
            ->set('target', $this->company->id)->set('name', 'Aziz')->set('phone', '90 123 45 67')
            ->assertSee('Janubiy filial')
            ->call('submit')->assertHasErrors('addressId');
        $this->assertSame(0, Lead::count());

        // The "Request" button of a row brings its shop; a shop of another company is ignored.
        $form->dispatch('lead-dealer', id: $this->company->id, place: $this->south->id)->assertSet('addressId', (string) $this->south->id)
            ->call('submit')->assertHasNoErrors();

        $this->assertSame($this->south->id, Lead::sole()->address_id);
        Notification::assertSentTo([$this->owner, $this->atSouth, $this->everywhere], NewLead::class);
        Notification::assertNotSentTo($this->atNorth, NewLead::class);
    }

    public function test_dealer_with_one_location_gets_it_without_a_question(): void
    {
        $company = $this->makeCompany(['brand' => 'One Shop']);
        $shop = Address::create(['company_id' => $company->id, 'city_id' => $this->north->city_id, 'name' => 'Shop']);

        Livewire::test(LeadForm::class, ['source' => 'partner_page', 'companyId' => $company->id])
            ->assertSet('addressId', (string) $shop->id)->assertDontSee(__('locations.choose_shop'))
            ->set('name', 'Aziz')->set('phone', '90 123 45 67')->call('submit')->assertHasNoErrors();

        $this->assertSame($shop->id, Lead::sole()->address_id);
        // From the bot or chat there is no form: the only location is still recorded.
        $this->assertSame($shop->id, app(Leads::class)->create(['type' => 'dealer', 'source' => 'telegram', 'company_id' => $company->id, 'name' => 'A', 'phone' => '+998901234567'])->address_id);
    }

    public function test_employee_sees_only_the_requests_of_their_location(): void
    {
        $mine = $this->send(['address_id' => $this->north->id, 'name' => 'Shimol mijozi']);
        $theirs = $this->send(['address_id' => $this->south->id, 'name' => 'Janub mijozi']);
        $nowhere = $this->send(['name' => 'Manzilsiz mijoz']);

        $this->actingAs($this->atNorth)->get(route('marketplace.leads.index'))->assertOk()
            ->assertSee('Shimol mijozi')->assertDontSee('Janub mijozi')->assertDontSee('Manzilsiz mijoz');
        $this->get(route('marketplace.leads.show', $mine))->assertOk()->assertSee('Shimoliy filial');
        $this->get(route('marketplace.leads.show', $theirs))->assertNotFound();
        $this->patch(route('marketplace.leads.update', $theirs), ['status' => 'won'])->assertNotFound();
        $this->assertSame('new', $theirs->fresh()->status);

        // A colleague of another location can't be made responsible; a request given by hand becomes visible.
        $this->patch(route('marketplace.leads.update', $mine), ['status' => 'in_progress', 'assigned_user_id' => $this->atSouth->id])
            ->assertSessionHasErrors('assigned_user_id');
        $this->actingAs($this->owner)->patch(route('marketplace.leads.update', $nowhere), ['status' => 'in_progress', 'assigned_user_id' => $this->atNorth->id])
            ->assertSessionHasNoErrors();
        $this->assertSame($this->north->id, $nowhere->fresh()->address_id);
        $this->actingAs($this->atNorth)->get(route('marketplace.leads.show', $nowhere))->assertOk();

        foreach ([$this->owner, $this->everywhere] as $all) {
            $this->actingAs($all)->get(route('marketplace.leads.index'))->assertOk()
                ->assertSee('Shimol mijozi')->assertSee('Janub mijozi')->assertSee('Manzilsiz mijoz');
        }
    }

    public function test_region_request_reaches_the_location_in_that_region_and_stays_with_who_took_it(): void
    {
        $lead = app(Leads::class)->create(['type' => 'region', 'source' => 'region_form', 'region_id' => $this->south->city->region_id, 'name' => 'Dilnoza', 'phone' => '+998935556677']);

        Notification::assertSentTo([$this->owner, $this->atSouth, $this->everywhere], RegionLeadAvailable::class);
        Notification::assertNotSentTo($this->atNorth, RegionLeadAvailable::class);

        $this->actingAs($this->atNorth)->get(route('marketplace.leads.index'))->assertOk()->assertDontSee(route('marketplace.leads.show', $lead));
        $this->post(route('marketplace.leads.accept', $lead))->assertSessionHas('error');
        $this->assertNull($lead->fresh()->company_id);

        $this->actingAs($this->atSouth)->post(route('marketplace.leads.accept', $lead))->assertRedirect(route('marketplace.leads.show', $lead));
        $this->assertSame([$this->company->id, $this->south->id], [$lead->fresh()->company_id, $lead->fresh()->address_id]);
    }

    public function test_owner_assigns_a_location_in_the_employee_form(): void
    {
        $foreign = Address::create(['company_id' => $this->makeCompany()->id, 'city_id' => $this->north->city_id, 'name' => 'Begona']);
        $fields = ['name' => 'Ali', 'email' => 'ali@example.com', 'lang' => 'uz', 'password' => 'Secret-pass-123', 'password_confirmation' => 'Secret-pass-123', 'permissions' => ['view_leads']];

        $this->actingAs($this->owner)->get(route('marketplace.team.create'))->assertOk()
            ->assertSee('name="address_id"', false)->assertSee('Janubiy filial')->assertSee(__('locations.all'));
        $this->post(route('marketplace.team.store'), $fields + ['address_id' => $foreign->id])->assertSessionHasErrors('address_id');
        $this->post(route('marketplace.team.store'), $fields + ['address_id' => $this->south->id])->assertSessionHasNoErrors();

        $ali = User::where('email', 'ali@example.com')->firstOrFail();
        $this->assertSame($this->south->id, $ali->address_id);
        $this->get(route('marketplace.team.index'))->assertOk()->assertSee('Janubiy filial');

        // Back to all locations.
        $this->put(route('marketplace.team.update', $ali), ['name' => 'Ali', 'email' => 'ali@example.com', 'lang' => 'uz', 'address_id' => ''])->assertSessionHasNoErrors();
        $this->assertNull($ali->fresh()->address_id);
    }

    public function test_location_with_employees_cannot_be_deleted(): void
    {
        $this->actingAs($this->owner)->delete(route('marketplace.locations.destroy', $this->north))
            ->assertSessionHas('error', __('locations.has_employees'));
        $this->assertNotNull($this->north->fresh());

        $this->atNorth->update(['address_id' => null]);
        $this->delete(route('marketplace.locations.destroy', $this->north))->assertSessionHas('success');
        $this->assertNull($this->north->fresh());
    }
}
