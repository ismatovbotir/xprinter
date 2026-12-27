<?php

namespace App\Http\Controllers\Marketplace;

use App\Http\Controllers\Controller;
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
        $company = $this->company()->loadCount('addresses');

        return view('marketplace.company.show', compact('company'));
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
}
