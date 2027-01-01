<?php

namespace App\Http\Controllers\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\Region;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Shops, warehouses and service points of the owner's company. Create and edit share one modal on the list page. */
class LocationController extends Controller
{
    public function index(Request $request): View
    {
        $company = $request->user()->company;

        return view('marketplace.locations.index', [
            'company' => $company,
            'locations' => $company->addresses()
                ->with('city.translations', 'city.region.translations')
                ->orderBy('id')
                ->get(),
            'regions' => Region::with('translations', 'cities.translations')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->user()->company->addresses()->create($this->validated($request) + ['user_id' => $request->user()->id]);

        return redirect()->route('marketplace.locations.index')->with('success', __('locations.created'));
    }

    public function update(Request $request, Address $location): RedirectResponse
    {
        $this->authorizeLocation($request, $location);
        $location->update($this->validated($request));

        return redirect()->route('marketplace.locations.index')->with('success', __('locations.updated'));
    }

    public function destroy(Request $request, Address $location): RedirectResponse
    {
        $this->authorizeLocation($request, $location);

        // Region requests and repairs are routed by location: without one the dealer gets none.
        if ($request->user()->company->addresses()->count() <= 1) {
            return redirect()->route('marketplace.locations.index')->with('error', __('locations.last_one'));
        }

        // Otherwise its employees would silently start seeing every location's requests.
        if ($location->employees()->exists()) {
            return redirect()->route('marketplace.locations.index')->with('error', __('locations.has_employees'));
        }

        $location->delete();

        return redirect()->route('marketplace.locations.index')->with('success', __('locations.deleted'));
    }

    private function validated(Request $request): array
    {
        // A copied Yandex link can be longer than the column; its coordinates are not.
        if (is_string($request->input('location'))) {
            $request->merge(['location' => Address::normalizeMapPoint($request->input('location'))]);
        }

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'city_id' => ['required', 'integer', 'exists:cities,id'],
            'description' => ['required', 'string', 'max:500'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            // Buyers find the nearest dealer by this point.
            'location' => ['bail', 'required', 'string', 'max:255', function ($field, $value, $fail) {
                if (! Address::inUzbekistan(Address::point($value))) {
                    $fail(__('locations.bad_point'));
                }
            }],
        ], ['location.required' => __('locations.bad_point')], [
            'name' => __('locations.name'),
            'city_id' => __('locations.city'),
            'description' => __('locations.street'),
            'postal_code' => __('locations.postal_code'),
            'location' => __('locations.map'),
        ]);
    }

    private function authorizeLocation(Request $request, Address $location): void
    {
        abort_unless($location->company_id === $request->user()->company_id, 403);
    }
}
