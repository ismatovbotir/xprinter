<?php

namespace App\Http\Controllers\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Company;
use App\Models\User;
use App\Notifications\NewLead;
use App\Services\Leads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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
        $status = in_array($request->query('status'), array_keys(Lead::STATUSES), true) ? $request->query('status') : null;

        $leads = Lead::visibleTo($request->user())
            ->with(['product', 'assignedUser', 'address.city.translations'])
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($request->boolean('mine'), fn ($q) => $q->where('assigned_user_id', auth()->id()))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $open = Lead::openFor($request->user())->with(['product', 'region.translations'])->latest()->limit(20)->get();

        $counts = Lead::visibleTo($request->user())
            ->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('marketplace.leads.index', compact('leads', 'open', 'counts', 'status'));
    }

    public function show(Lead $lead): View|RedirectResponse
    {
        $this->authorizeInbox();
        $company = auth()->user()->company;
        $isOpen = $lead->isOpenRegionRequest() && Lead::openFor(auth()->user())->whereKey($lead->id)->exists();

        if (! $this->mine($lead) && ! $isOpen) {
            // Another location's request is simply not there for this employee.
            abort_if($lead->company_id === $company->id, 404);
            // The link from the region message, opened too late: say why instead of "not found".
            abort_unless($lead->type === 'region' && $company->regionIds()->contains($lead->region_id), 404);

            return redirect()->route('marketplace.leads.index')->with('error', $this->whyClosed($lead));
        }

        $lead->load(['product.category', 'region.translations', 'assignedUser', 'address.city.translations']);
        $team = $this->team($company, $lead);

        return view('marketplace.leads.show', compact('lead', 'isOpen', 'team'));
    }

    public function accept(Lead $lead, Leads $leads): RedirectResponse
    {
        $this->authorizeInbox();
        $company = auth()->user()->company;

        // Already taken (by anyone, us included) or outside our regions.
        if (! Lead::openFor(auth()->user())->whereKey($lead->id)->exists() || ! $leads->accept($lead, auth()->user())) {
            return redirect()->route('marketplace.leads.index')
                ->with('error', $this->whyClosed($lead->fresh()));
        }

        return redirect()->route('marketplace.leads.show', $lead)
            ->with('success', __('cabinet.lead_yours'));
    }

    public function update(Request $request, Lead $lead, Leads $leads): RedirectResponse
    {
        $this->authorizeInbox();
        $company = auth()->user()->company;
        abort_unless($this->mine($lead), 404);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Lead::STATUSES))],
            'assigned_user_id' => ['nullable', Rule::in($this->team($company, $lead)->pluck('id')->push($lead->assigned_user_id)->filter()->all())],
            'reply' => ['nullable', 'string', 'max:1000'],
        ], [], ['reply' => __('track.reply')]);

        // Given to an employee of a location, a request without one becomes that location's.
        $responsible = User::find($data['assigned_user_id'] ?? null);
        $leads->answer($lead, ['assigned_user_id' => $responsible?->id, 'address_id' => $lead->address_id ?? $responsible?->locationId()] + $data, $company->phone);

        // A colleague who was just given the request hears about it.
        if ($lead->wasChanged('assigned_user_id') && $lead->assigned_user_id && $lead->assigned_user_id !== $request->user()->id) {
            $lead->assignedUser()->first()?->notify(new NewLead($lead));
        }

        return redirect()->route('marketplace.leads.show', $lead)->with('success', __('cabinet.saved'));
    }

    /** The company's request, and for an employee of a location: that location's or given to them. */
    private function mine(Lead $lead): bool
    {
        return Lead::visibleTo(auth()->user())->whereKey($lead->id)->exists();
    }

    /** Owner and employees who may see this request. One without a location can be given to anybody. */
    private function team(Company $company, Lead $lead): Collection
    {
        return $company->users()->whereIn('role', ['owner', 'user'])->with('address.city')->get()
            ->filter(fn (User $u) => $u->hasPermission('view_leads') && (! $lead->address_id || $u->coversLocation($lead->address_id)))->values();
    }

    private function whyClosed(Lead $lead): string
    {
        return $lead->isOpenRegionRequest() && ! auth()->user()->company->subscriptionActive()
            ? __('requests.subscription_ended')
            : __('cabinet.lead_taken');
    }
}
