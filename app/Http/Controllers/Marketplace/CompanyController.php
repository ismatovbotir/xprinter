<?php

namespace App\Http\Controllers\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\ServiceCenterRequested;
use App\Notifications\VatCheckRequested;
use App\Services\CompanyLogo;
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
        $company = $this->company()->load('certificates')->loadCount('addresses');

        return view('marketplace.company.show', compact('company'));
    }

    /** Only a certificate of the owner's own company. */
    public function certificate(int $certificate)
    {
        return $this->company()->certificates()->findOrFail($certificate)->download();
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

        $message = __($company->hasPendingServiceRequest() ? 'cabinet.company_saved_service' : 'cabinet.company_saved');

        return back()->with('success', $message);
    }

    public function storeLogo(Request $request)
    {
        $rules = collect(CompanyLogo::RULES)->map(fn ($rule) => \Illuminate\Support\Str::before($rule, ':'))->push('uploaded');
        $request->validate(['logo' => CompanyLogo::RULES], $rules->mapWithKeys(fn ($rule) => ["logo.{$rule}" => __('logo.invalid')])->all());

        return CompanyLogo::store($this->company(), $request->file('logo'))
            ? back()->with('success', __('logo.saved'))
            : back()->withErrors(['logo' => __('logo.invalid')]);
    }

    public function destroyLogo()
    {
        CompanyLogo::remove($this->company());

        return back()->with('success', __('logo.removed'));
    }

    /** Only an admin sets vat_status; the owner can ask for a check. */
    public function requestVatCheck()
    {
        $company = $this->company();

        if ($company->vat_status !== 'payer' && ! $company->hasPendingVatRequest()) {
            $company->update(['vat_requested_at' => now(), 'vat_claimed' => 'payer']);
            Notification::send(User::where('role', 'admin')->get(), new VatCheckRequested($company));
        }

        return back()->with('success', __('vat_request.sent'));
    }
}
