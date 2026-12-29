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
        return $attrs + ['name' => 'Chilonzor filiali', 'city_id' => $this->makeCity()->id, 'description' => 'Bunyodkor 1', 'location' => '41.285, 69.203'];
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

    public function test_form_always_has_a_map_and_yandex_gets_the_key(): void
    {
        $this->actingAs($this->makeOwnerWithCompany());
        $index = route('marketplace.locations.index');

        config(['services.yandex.maps_key' => null]);
        $this->get($index)->assertOk()->assertSee('id="loc-map-box"', false)->assertSee('data-yandex-key=""', false);

        config(['services.yandex.maps_key' => 'test-key']);
        $this->get($index)->assertOk()->assertSee('data-yandex-key="test-key"', false)->assertSee('id="loc-map-box"', false);
    }

    public function test_form_lists_regions_and_uzbek_names_for_the_pin(): void
    {
        $city = $this->makeCity();
        $city->region->translations()->updateOrCreate(['lang' => 'uz'], ['name' => "Farg'ona viloyati"]);
        $city->translations()->updateOrCreate(['lang' => 'uz'], ['name' => 'Quva']);
        $city = $city->fresh();
        $owner = $this->makeOwnerWithCompany();
        $owner->update(['lang' => 'ru']);

        $this->actingAs($owner)->get(route('marketplace.locations.index'))->assertOk()
            ->assertSee('id="loc-region"', false)
            ->assertSee('data-region="'.$city->region_id.'" data-name="'.e($city->region->translations->firstWhere('lang', 'uz')->name).'"', false)
            ->assertSee('<option value="'.$city->id.'" data-name="'.e($city->translations->firstWhere('lang', 'uz')->name).'"', false);
    }

    public function test_map_link_puts_a_pin_on_coordinates_and_searches_text(): void
    {
        $this->assertSame('https://yandex.uz/maps/?pt=69.203,41.285&z=17&l=map', (new Address(['location' => '41.285, 69.203']))->mapUrl());
        $this->assertSame('https://yandex.uz/maps/?text=Chilonzor+1', (new Address(['location' => 'Chilonzor 1']))->mapUrl());
        $this->assertNull((new Address)->mapUrl());
    }

    public function test_a_pasted_yandex_link_becomes_coordinates(): void
    {
        $long = 'https://yandex.uz/maps/10335/tashkent/?ll=69.200000%2C41.200000&whatshere%5Bpoint%5D=69.279737%2C41.311158&z=17&x='.str_repeat('a', 300);
        $this->assertSame('41.311158, 69.279737', \App\Models\Address::normalizeMapPoint($long));
        $this->assertSame('41.2, 69.2', \App\Models\Address::normalizeMapPoint('https://yandex.uz/maps/?ll=69.2%2C41.2&z=12'));
        $this->assertSame('41.3, 69.2', \App\Models\Address::normalizeMapPoint(' 41.3, 69.2 '));

        $short = 'https://yandex.uz/maps/-/CDabc123';
        $this->assertSame($short, (new \App\Models\Address)->forceFill(['location' => \App\Models\Address::normalizeMapPoint($short)])->mapUrl());
        // Any other address is searched for, never opened as a link.
        $this->assertStringStartsWith('https://yandex.uz/maps/?text=', (new \App\Models\Address)->forceFill(['location' => 'https://yandex.uz.evil.com/maps/'])->mapUrl());

        $city = $this->makeCity();
        $owner = $this->makeOwnerWithCompany();
        $this->actingAs($owner)->post(route('marketplace.locations.store'), ['name' => 'Do\'kon', 'city_id' => $city->id, 'description' => 'Navoiy 1', 'location' => $long])->assertSessionHasNoErrors();
        $address = $owner->company->addresses()->sole();
        $this->assertSame('41.311158, 69.279737', $address->location);
        $this->assertSame([41.311158, 69.279737], [$address->latitude, $address->longitude]);
    }

    public function test_a_location_needs_a_point_in_uzbekistan(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $this->actingAs($owner);

        // Empty, a street, a short link without coordinates, longitude first, another country.
        foreach (['', 'Chilonzor 1', 'https://yandex.uz/maps/-/CDabc123', '69.279737, 41.311158', '55.75, 37.61'] as $bad) {
            $this->post(route('marketplace.locations.store'), $this->payload(['location' => $bad]))->assertSessionHasErrors('location');
        }
        $this->assertSame(0, $owner->company->addresses()->count());

        $this->post(route('marketplace.locations.store'), $this->payload())->assertSessionHasNoErrors();
        $address = $owner->company->addresses()->sole();
        $address->update(['location' => '40.1, 67.8']);
        $this->assertSame([40.1, 67.8], [$address->fresh()->latitude, $address->fresh()->longitude]);
    }
}
