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
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OnboardingController extends Controller
{
    /** INN (9 digits) or PINFL of a sole trader (14 digits). */
    private const INN = '/^(\d{9}|\d{14})$/';

    public function __construct(private readonly HippoRegistry $registry) {}

    public function show()
    {
        $user = auth()->user();

        if ($user->company && ! $user->company->isRejected()) {
            return redirect()->route('marketplace.pending');
        }

        $countries = Country::with('translations')->get();
        $regions   = Region::with('translations')->get();
        $cities    = City::with('translations')->get();

        $terms = PartnerTerm::current();

        return view('marketplace.onboarding', compact('countries', 'regions', 'cities', 'terms', 'user') + [
            // A rejected application is corrected in the same form and sent again.
            'company' => $user->company,
            'address' => $user->company?->addresses()->oldest('id')->first(),
            'askPersonal' => $this->needsPersonalData($user),
            'askMobile' => ! $this->phoneConfirmed($user),
            'canLookup' => $this->registry->isConfigured(),
        ]);
    }

    /** Application status; pointless once approved or before anything was sent. */
    public function pending()
    {
        $company = auth()->user()->company;

        return match (true) {
            ! $company => redirect()->route('marketplace.onboarding'),
            $company->isApproved() => redirect()->route('marketplace.dashboard'),
            default => view('marketplace.pending'),
        };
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
            ? ['status' => 'found', 'region_id' => $this->registry->regionId($info)] + Arr::except($info, 'branch')
            : ['status' => 'not_found']);
    }

    /** Accounts created by an admin or before these fields existed. */
    private function needsPersonalData(User $user): bool
    {
        return ! $user->last_name || ! $user->phone;
    }

    private function phoneConfirmed(User $user): bool
    {
        return $user->telegram_chat_id && $user->phone;
    }

    public function store(Request $request)
    {
        $user = auth()->user();

        $rejected = $user->company;
        if ($rejected && ! $rejected->isRejected()) {
            return redirect()->route('marketplace.pending');
        }

        $terms = PartnerTerm::current();
        $request->merge(['inn' => preg_replace('/\s/', '', (string) $request->input('inn'))]);

        $data = $request->validate([
            'name'    => ['required', 'string', 'max:255'],
            'legal_form' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:500'],
            'vat_claimed' => ['nullable', 'in:payer'],
            'brand'   => ['required', 'string', 'max:255'],
            'inn'     => ['required', 'regex:'.self::INN, Rule::unique('companies', 'inn')->ignore($rejected?->id)],
            'phone'   => ['required', 'string', 'max:20'],
            'types'   => ['required', 'array', 'min:1'],
            'types.*' => ['in:retail,partner,service'],
            'city_id' => ['required', 'exists:cities,id'],
        ] + ($this->needsPersonalData($user) ? [
            'first_name' => ['required', 'string', 'max:255'],
            'last_name'  => ['required', 'string', 'max:255'],
            // The number Telegram has already confirmed stays.
            'mobile'     => [Rule::excludeIf($this->phoneConfirmed($user)), 'required', new UzPhone],
        ] : []) + ($terms ? ['terms' => ['accepted']] : []), [
            'inn.regex' => __('cabinet.inn_bad'),
            'terms.accepted' => __('cabinet.terms_required'),
        ]);

        // Our own copy for the admin, never what the browser sent (cached since the form's lookup).
        $registryData = rescue(fn () => $this->registry->find($data['inn']), report: false);
        // A VAT code in the register is enough; only a claim without it waits for the admin.
        $vatPayer = ($registryData['vat_payer'] ?? null) === true;
        $claimsVat = ! $vatPayer && ($data['vat_claimed'] ?? null) === 'payer';
        $sameInn = $rejected?->inn === $data['inn'];

        $fields = [
            'name'             => $data['name'],
            'brand'            => $data['brand'],
            'inn'              => $data['inn'],
            'phone'            => $data['phone'],
            'legal_form'       => $data['legal_form'] ?? null,
            'types'            => $data['types'],
            'status'           => 'pending',
            'vat_claimed'      => $vatPayer ? 'payer' : ($data['vat_claimed'] ?? null),
            'vat_requested_at' => $claimsVat ? now() : null,
            'registry_data'    => $registryData,
        ];
        // What an admin or the factory confirmed belongs to the legal entity, so a new INN starts from zero.
        $unverified = ['vat_status' => 'non_payer', 'manufacturer_status' => 'none'];
        $vat = $vatPayer ? ['vat_status' => 'payer'] : [];

        if ($rejected) {
            $rejected->update($fields + ['admin_note' => null] + $vat + ($sameInn ? [] : $unverified));
            $company = $rejected;
        } else {
            $company = Company::create($fields + $vat + $unverified + ['slug' => $this->uniqueSlug($data['brand'])]);
        }

        $user->update(['company_id' => $company->id] + (isset($data['first_name']) ? [
            'name' => $data['first_name'],
            'last_name' => $data['last_name'],
        ] : []) + (isset($data['mobile']) ? ['phone' => Leads::normalizePhone($data['mobile'])] : []));

        if ($terms) {
            $company->acceptTerms($terms, $user, $request);
        }

        // The first location comes from the register's branch; what the owner typed or has already set stays.
        $branch = $registryData['branch'] ?? [];
        $address = $company->addresses()->oldest('id')->first() ?? new Address(['company_id' => $company->id]);
        $keep = $address->exists && $sameInn;
        $address->fill([
            'city_id' => $data['city_id'],
            'name' => ($keep ? $address->name : null) ?: Str::limit($branch['name'] ?? '', 250, '') ?: 'Asosiy manzil',
            'description' => ($data['address'] ?? null) ?: ($branch['address'] ?? null),
            'location' => ($keep ? $address->location : null) ?: ($branch['point'] ?? null),
        ])->save();

        Notification::send(User::where('role', 'admin')->get(), new CompanyApplied($company, $user, again: (bool) $rejected));

        return redirect()->route('marketplace.pending');
    }

    private function uniqueSlug(string $brand): string
    {
        $base = Str::slug($brand) ?: 'company';
        $slug = $base;
        $i    = 2;

        // /partners/join and /partners/terms are pages, not companies.
        while (in_array($slug, ['join', 'terms'], true) || Company::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
