<?php

namespace App\Http\Controllers\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\User;
use App\Services\Leads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LeadController extends Controller
{
    private function authorizeInbox(): void
    {
        abort_unless(auth()->user()->hasPermission('view_leads'), 403);
    }

    public function index(Request $request): View
    {
        $this->authorizeInbox();
        $company = auth()->user()->company;
        $status = array_key_exists($request->query('status'), Lead::STATUSES) ? $request->query('status') : null;

        $leads = Lead::where('company_id', $company->id)
            ->with(['product', 'assignedUser'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($request->boolean('mine'), fn ($q) => $q->where('assigned_user_id', auth()->id()))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $open = Lead::openForCompany($company)->with(['product', 'region.translations'])->latest()->limit(20)->get();

        $counts = Lead::where('company_id', $company->id)
            ->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('marketplace.leads.index', compact('leads', 'open', 'counts', 'status'));
    }

    public function show(Lead $lead): View
    {
        $this->authorizeInbox();
        $company = auth()->user()->company;
        $isOpen = $lead->isOpenRegionRequest() && Lead::openForCompany($company)->whereKey($lead->id)->exists();

        abort_unless($lead->company_id === $company->id || $isOpen, 404);

        $lead->load(['product.category', 'region.translations', 'assignedUser']);
        $team = $company->users()->whereIn('role', ['owner', 'user'])->get()
            ->filter(fn (User $u) => $u->hasPermission('view_leads'));

        return view('marketplace.leads.show', compact('lead', 'isOpen', 'team'));
    }

    public function accept(Lead $lead, Leads $leads): RedirectResponse
    {
        $this->authorizeInbox();
        $company = auth()->user()->company;

        // Already taken (by anyone, us included) or outside our regions.
        if (! Lead::openForCompany($company)->whereKey($lead->id)->exists() || ! $leads->accept($lead, auth()->user())) {
            return redirect()->route('marketplace.leads.index')
                ->with('error', "Bu so'rovni boshqa diler allaqachon qabul qildi.");
        }

        return redirect()->route('marketplace.leads.show', $lead)
            ->with('success', "So'rov sizniki. Mijozga hoziroq qo'ng'iroq qiling.");
    }

    public function update(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorizeInbox();
        $company = auth()->user()->company;
        abort_unless($lead->company_id === $company->id, 404);

        $teamIds = $company->users()->pluck('id')->all();
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Lead::STATUSES))],
            'assigned_user_id' => ['nullable', Rule::in($teamIds)],
        ]);

        $closing = in_array($data['status'], ['won', 'lost', 'spam'], true);
        $lead->update([
            'status' => $data['status'],
            'assigned_user_id' => $data['assigned_user_id'] ?? null,
            'closed_at' => $closing ? ($lead->closed_at ?? now()) : null,
        ]);

        return redirect()->route('marketplace.leads.show', $lead)->with('success', 'Saqlandi');
    }
}
