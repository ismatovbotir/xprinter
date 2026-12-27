<?php

namespace Tests\Feature;

use App\Models\Address;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class LocationsTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    private function payload(array $attrs = []): array
    {
        return $attrs + ['name' => 'Chilonzor filiali', 'city_id' => $this->makeCity()->id, 'description' => 'Bunyodkor 1'];
    }

    public function test_owner_adds_edits_and_deletes_locations(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $this->actingAs($owner);
        $index = route('marketplace.locations.index');

        $this->post(route('marketplace.locations.store'), $this->payload())->assertRedirect($index);
        $this->post(route('marketplace.locations.store'), $this->payload(['name' => 'Ombor']))->assertRedirect($index);
        $this->assertSame(2, $owner->company->addresses()->count());

        $location = Address::where('name', 'Ombor')->firstOrFail();
        $this->put(route('marketplace.locations.update', $location), $this->payload(['name' => 'Yangi ombor', 'location' => '41.2, 69.2']))
            ->assertRedirect($index);
        $this->get($index)->assertOk()->assertSee('Yangi ombor')->assertSee('Chilonzor filiali');
        $this->get(route('marketplace.company.show'))->assertOk()->assertSee($index);

        $this->delete(route('marketplace.locations.destroy', $location))->assertSessionHas('success');
        $this->assertModelMissing($location);
    }

    public function test_last_location_cannot_be_deleted(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $location = $owner->company->addresses()->create($this->payload());

        $this->actingAs($owner)->delete(route('marketplace.locations.destroy', $location))->assertSessionHas('error');
        $this->assertModelExists($location);
    }

    public function test_failed_edit_reopens_the_same_location(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $location = $owner->company->addresses()->create($this->payload());

        $this->actingAs($owner)->from(route('marketplace.locations.index'))->followingRedirects()
            ->put(route('marketplace.locations.update', $location), ['editing_id' => $location->id, 'name' => ''])
            ->assertOk()
            ->assertSee('action="'.route('marketplace.locations.update', $location).'"', false)
            ->assertSee('dialog.showModal(); ', false);
    }

    public function test_another_company_and_operators_have_no_access(): void
    {
        $location = $this->makeCompany()->addresses()->create($this->payload());
        $owner = $this->makeOwnerWithCompany();

        $this->actingAs($owner)->put(route('marketplace.locations.update', $location), $this->payload())->assertForbidden();
        $this->actingAs($owner)->delete(route('marketplace.locations.destroy', $location))->assertForbidden();
        $this->actingAs($this->makeUser('user', $owner->company))->get(route('marketplace.locations.index'))->assertForbidden();
    }
}
