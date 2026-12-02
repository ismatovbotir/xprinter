<?php

namespace App\Http\Controllers\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\City;
use App\Models\Region;
use App\Models\User;
use App\Notifications\ServiceCenterRequested;
use Illuminate\Support\Facades\Notification;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    private function company()
    {
        return auth()->user()->company;
    }

    public function show()
    {
        $company = $this->company()->load('addresses.city.region', 'addresses.city.translations');
        $regions = Region::with('translations', 'cities.translations')->get();
        return view('marketplace.company.show', compact('company', 'regions'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'brand' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'types' => ['nullable', 'array'],
            'types.*' => ['in:retail,partner,service'],
        ]);

        $company = $this->company();
        $types = array_values(array_unique($data['types'] ?? []));
        $wantsService = in_array('service', $types, true);

        // "service" routes every repair request in the dealer's regions to them, so only admin grants it.
        if ($wantsService && ! $company->isServiceCenter()) {
            $types = array_values(array_diff($types, ['service']));
            if (! $company->service_requested_at) {
                $company->service_requested_at = now();
                Notification::send(User::where('role', 'admin')->get(), new ServiceCenterRequested($company));
            }
        } elseif (! $wantsService) {
            $company->service_requested_at = null;
        }

        $company->fill([
            'brand' => $data['brand'] ?? null,
            'phone' => $data['phone'] ?? null,
            'types' => $types,
        ])->save();

        $message = $company->hasPendingServiceRequest()
            ? 'Kompaniya ma\'lumotlari yangilandi. Servis markazi so\'rovi administratorga yuborildi.'
            : 'Kompaniya ma\'lumotlari yangilandi.';

        return back()->with('success', $message);
    }

    public function storeAddress(Request $request)
    {
        $data = $request->validate([
            'city_id'     => ['required', 'exists:cities,id'],
            'name'        => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:500'],
            'postal_code' => ['nullable', 'string', 'max:20'],
        ]);

        $company = $this->company();
        $data['company_id'] = $company->id;
        $data['user_id']    = auth()->id();

        Address::create($data);

        return back()->with('success', 'Manzil qo\'shildi.');
    }

    public function destroyAddress(Address $address)
    {
        if ($address->company_id !== $this->company()->id) {
            abort(403);
        }

        $address->delete();

        return back()->with('success', 'Manzil o\'chirildi.');
    }
}
