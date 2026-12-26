<?php

namespace App\Http\Controllers\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Models\City;
use App\Models\Company;
use App\Models\Country;
use App\Models\PartnerTerm;
use App\Models\Region;
use App\Models\User;
use App\Notifications\CompanyApplied;
use App\Rules\UzPhone;
use App\Services\Company\HippoRegistry;
use App\Services\Company\RegistryUnavailable;
use App\Services\Leads;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class OnboardingController extends Controller
{
    /** INN (9 digits) or PINFL of a sole trader (14 digits). */
    private const INN = '/^(\d{9}|\d{14})$/';

    public function __construct(private readonly HippoRegistry $registry) {}

    public function show()
    {
        $user = auth()->user();

        if ($user->company) {
            return redirect()->route('marketplace.pending');
        }

        $countries = Country::with('translations')->get();
        $regions   = Region::with('translations')->get();
        $cities    = City::with('translations')->get();

        $terms = PartnerTerm::current();

        return view('marketplace.onboarding', compact('countries', 'regions', 'cities', 'terms', 'user') + [
            'askPersonal' => $this->needsPersonalData($user),
            'canLookup' => $this->registry->isConfigured(),
        ]);
    }

    /** Fills the form from hippo.uz by INN; the owner can still edit everything. */
    public function companyInfo(Request $request): JsonResponse
    {
        $request->merge(['inn' => preg_replace('/\s/', '', (string) $request->query('inn'))]);
        $inn = $request->validate(['inn' => ['required', 'regex:'.self::INN]])['inn'];

        try {
            $info = $this->registry->find($inn);
        } catch (RegistryUnavailable) {
            return response()->json(['status' => 'unavailable']);
        }

        return response()->json($info
            ? ['status' => 'found', 'region_id' => $this->registry->regionId($info)] + $info
            : ['status' => 'not_found']);
    }

    /** Accounts created by an admin or before these fields existed. */
    private function needsPersonalData(User $user): bool
    {
        return ! $user->last_name || ! $user->phone;
    }

    public function store(Request $request)
    {
        $user = auth()->user();

        if ($user->company) {
            return redirect()->route('marketplace.pending');
        }

        $terms = PartnerTerm::current();
        $request->merge(['inn' => preg_replace('/\s/', '', (string) $request->input('inn'))]);

        $data = $request->validate([
            'name'    => ['required', 'string', 'max:255'],
            'legal_form' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'vat_claimed' => ['nullable', 'in:payer,non_payer'],
            'brand'   => ['required', 'string', 'max:255'],
            'inn'     => ['required', 'regex:'.self::INN, 'unique:companies,inn'],
            'phone'   => ['required', 'string', 'max:20'],
            'types'   => ['required', 'array', 'min:1'],
            'types.*' => ['in:retail,partner,service'],
            'city_id' => ['required', 'exists:cities,id'],
        ] + ($this->needsPersonalData($user) ? [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name'  => ['required', 'string', 'max:255'],
            'mobile'     => ['required', new UzPhone],
        ] : []) + ($terms ? ['terms' => ['accepted']] : []), [
            'inn.regex' => "INN 9 ta raqamdan (yakka tartibdagi tadbirkor uchun JShShIR 14 ta raqamdan) iborat bo'lishi kerak.",
            'terms.accepted' => 'Hamkorlik shartlarini qabul qilish kerak.',
        ]);

        // Our own copy for the admin, never what the browser sent (cached since the form's lookup).
        $registryData = rescue(fn () => $this->registry->find($data['inn']), report: false);

        $company = Company::create([
            'brand'               => $data['brand'],
            'inn'                 => $data['inn'],
            'phone'               => $data['phone'],
            'types'               => $data['types'],
            'status'              => 'pending',
            'vat_status'          => 'non_payer', // confirmed only by an admin
            'vat_claimed'         => $data['vat_claimed'] ?? null,
            'registry_data'       => $registryData,
            'legal_form'          => $data['legal_form'] ?? null,
            'manufacturer_status' => 'none',
            'name'                => $data['name'],
            'slug'                => $this->uniqueSlug($data['brand']),
        ]);

        $user->update(['company_id' => $company->id] + (isset($data['mobile']) ? [
            'name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'phone' => Leads::normalizePhone($data['mobile']),
        ] : []));

        if ($terms) {
            $company->acceptTerms($terms, $user, $request);
        }

        Address::create([
            'company_id' => $company->id,
            'city_id'    => $data['city_id'],
            'name'       => 'Asosiy manzil',
            'description' => $data['address'] ?? null,
        ]);

        Notification::send(User::where('role', 'admin')->get(), new CompanyApplied($company, $user));

        return redirect()->route('marketplace.pending');
    }

    private function uniqueSlug(string $brand): string
    {
        $base = Str::slug($brand) ?: 'company';
        $slug = $base;
        $i    = 2;

        while (Company::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
