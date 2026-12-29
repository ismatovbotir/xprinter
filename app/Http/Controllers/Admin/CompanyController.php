<?php

namespace App\Http\Controllers\Admin;

use App\Notifications\CompanyStatusChanged;
use Illuminate\Support\Facades\Notification;
use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanyController extends Controller
{
    public function index(Request $request): View
    {
        $companies = Company::with('users')
            ->when($request->search, fn($q) =>
                // Grouped: otherwise the status filter does not apply to the brand and INN matches.
                $q->where(fn($w) => $w->where('name', 'like', "%{$request->search}%")
                    ->orWhere('brand', 'like', "%{$request->search}%")
                    ->orWhere('inn', 'like', "%{$request->search}%"))
            )
            ->when($request->status, fn($q) =>
                $q->where('status', $request->status)
            )
            ->when($request->waiting === 'vat', fn($q) => $q->vatRequested())
            ->when($request->waiting === 'service', fn($q) => $q->serviceRequested())
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.companies.index', compact('companies'));
    }

    public function pending(): View
    {
        $companies = Company::with('users')
            ->where('status', 'pending')
            ->latest()
            ->get();

        return view('admin.companies.pending', compact('companies'));
    }

    public function show(Company $company): View
    {
        $company->load('users', 'addresses', 'contacts', 'certificates');
        return view('admin.companies.show', compact('company'));
    }

    /** Offline subscription payment: extends the company's paid period by N months. */
    public function recordPayment(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'months'  => ['required', 'integer', 'min:1', 'max:24'],
            'amount'  => ['required', 'integer', 'min:0', 'max:1000000000'],
            'note'    => ['nullable', 'string', 'max:255'],
            'paid_on' => ['nullable', 'date', 'before_or_equal:today'],
            'method'  => ['nullable', \Illuminate\Validation\Rule::in(array_keys(\App\Models\SubscriptionPayment::METHODS))],
        ]);

        $payment = \App\Services\Billing::pay($company, $data, $request->user());

        $to = $request->boolean('from_billing') ? redirect()->route('admin.billing.index')
            : redirect()->route('admin.companies.show', $company)->withFragment('subscription');

        return $to->with('success', "To'lov qayd etildi: {$company->displayName()}, obuna " . $payment->period_to->format('d.m.Y') . ' gacha.');
    }

    public function edit(Company $company): View
    {
        return view('admin.companies.edit', compact('company'));
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $request->validate([
            'name'                => 'required|string|max:255',
            'brand'               => 'nullable|string|max:255',
            'inn'                 => ['nullable', 'string', 'max:20', \Illuminate\Validation\Rule::unique('companies', 'inn')->ignore($company->id)],
            'phone'               => 'nullable|string|max:30',
            'legal_form'          => 'nullable|string|max:100',
            'status'              => 'required|in:pending,approved,rejected',
            'vat_status'          => 'required|in:non_payer,payer',
            'manufacturer_status' => 'required|in:none,authorized_partner,authorized_distributor',
            // The owner has to know what to fix.
            'admin_note'          => [$request->input('status') === 'rejected' && $company->status !== 'rejected' ? 'required' : 'nullable', 'string', 'max:1000'],
        ], ['inn.unique' => 'Bu INN boshqa kompaniyada bor.', 'admin_note.required' => 'Rad etish sababini yozing: uni egasi ko\'radi.']);

        $before = $company->only(['status', 'vat_status', 'manufacturer_status']);

        $company->update($request->only([
            'name', 'brand', 'inn', 'phone', 'legal_form',
            'status', 'vat_status', 'manufacturer_status',
        ]) + ['admin_note' => $request->input('status') === 'rejected' ? ($request->input('admin_note') ?: $company->admin_note) : null]);

        if ($company->status !== $before['status'] && in_array($company->status, ['approved', 'rejected'], true)) {
            $this->notifyOwners($company, $company->status);
        } elseif ($company->vat_status !== $before['vat_status']) {
            $this->notifyOwners($company, 'vat');
        }
        if ($company->isApproved() && $company->manufacturer_status !== $before['manufacturer_status']) {
            Notification::send($company->users()->where('role', 'owner')->get(), new \App\Notifications\XprinterStatusChanged($company));
        }

        if ($company->vat_status === 'payer') {
            $company->update(['vat_requested_at' => null]);
        }

        return redirect()->route('admin.companies.show', $company)
            ->with('success', "«{$company->name}» yangilandi");
    }

    /** A logo that breaks the rules; the owner can upload another one. */
    public function destroyLogo(Company $company): RedirectResponse
    {
        \App\Services\CompanyLogo::remove($company);

        return back()->with('success', 'Logotip olib tashlandi.');
    }

    public function destroy(Company $company): RedirectResponse
    {
        $name = $company->name;

        // Deleting takes offers, bills and payments with it, so only applications can be deleted.
        if ($company->isApproved() || \App\Models\SubscriptionPayment::where('company_id', $company->id)->exists()) {
            return back()->with('error', "«{$name}» o'chirilmaydi: kompaniya tasdiqlangan yoki to'lovlari bor. Savdoni to'xtatish uchun statusini \"Rad etildi\" qiling.");
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($company) {
            $company->users()->update(['company_id' => null]);
            $company->delete();
        });
        \App\Services\CompanyLogo::deleteFile($company->logo);

        return redirect()->route('admin.companies.index')
            ->with('success', "«{$name}» o'chirildi");
    }

    public function approve(Request $request, Company $company): RedirectResponse
    {
        // A second click or an old tab must not send the message again.
        if ($company->isApproved()) {
            return back()->with('success', "«{$company->name}» allaqachon tasdiqlangan");
        }

        $company->update([
            'status'     => 'approved',
            'admin_note' => $request->input('admin_note') ?: null,
        ]);
        $this->notifyOwners($company, 'approved');

        return redirect()->back()->with('success', "«{$company->name}» tasdiqlandi");
    }

    public function reject(Request $request, Company $company): RedirectResponse
    {
        $request->validate([
            'admin_note' => ['required', 'string', 'max:1000'],
        ]);

        $company->update([
            'status'     => 'rejected',
            'admin_note' => $request->input('admin_note'),
        ]);
        $this->notifyOwners($company, 'rejected');

        return redirect()->back()->with('success', "«{$company->name}» rad etildi");
    }

    /** Grant or refuse the "service" type the dealer asked for. */
    public function serviceRequest(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', 'in:approve,reject']]);
        abort_unless($company->hasPendingServiceRequest(), 404);

        if ($data['decision'] === 'approve') {
            $company->update([
                'types' => array_values(array_unique([...($company->types ?? []), 'service'])),
            ]);
            $this->notifyOwners($company, 'service_approved');

            return back()->with('success', "«{$company->name}» servis markazi sifatida tasdiqlandi");
        }

        $company->update(['service_requested_at' => null]);
        $this->notifyOwners($company, 'service_rejected');

        return back()->with('success', "«{$company->name}» servis markazi so'rovi rad etildi");
    }

    /** Confirm or refuse the "VAT payer" status the dealer declared. */
    public function vatRequest(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate(['decision' => ['required', 'in:approve,reject']]);
        abort_unless($company->hasPendingVatRequest(), 404);

        if ($data['decision'] === 'approve') {
            $company->update(['vat_status' => 'payer', 'vat_requested_at' => null]);
            $this->notifyOwners($company, 'vat');

            return back()->with('success', "«{$company->name}» QQS to'lovchi sifatida tasdiqlandi");
        }

        $company->update(['vat_requested_at' => null, 'vat_claimed' => null]);
        $this->notifyOwners($company, 'vat_rejected');

        return back()->with('success', "«{$company->name}» QQS so'rovi rad etildi");
    }

    /** @param 'approved'|'rejected'|'vat'|'vat_rejected'|'service_approved'|'service_rejected' $event */
    private function notifyOwners(Company $company, string $event): void
    {
        Notification::send($company->users()->where('role', 'owner')->get(), new CompanyStatusChanged($company, $event));
    }
}
