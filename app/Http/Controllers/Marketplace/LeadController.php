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

    public function show(Lead $lead): View|RedirectResponse
    {
        $this->authorizeInbox();
        $company = auth()->user()->company;
        $isOpen = $lead->isOpenRegionRequest() && Lead::openForCompany($company)->whereKey($lead->id)->exists();

        if ($lead->company_id !== $company->id && ! $isOpen) {
            // The link from the region message, opened too late: say why instead of "not found".
            abort_unless($lead->type === 'region' && $company->regionIds()->contains($lead->region_id), 404);

            return redirect()->route('marketplace.leads.index')->with('error', $this->whyClosed($lead));
        }

        $lead->load(['product.category', 'region.translations', 'assignedUser']);
        $team = $this->team($company);

        return view('marketplace.leads.show', compact('lead', 'isOpen', 'team'));
    }

    public function accept(Lead $lead, Leads $leads): RedirectResponse
    {
        $this->authorizeInbox();
        $company = auth()->user()->company;

        // Already taken (by anyone, us included) or outside our regions.
        if (! Lead::openForCompany($company)->whereKey($lead->id)->exists() || ! $leads->accept($lead, auth()->user())) {
            return redirect()->route('marketplace.leads.index')
                ->with('error', $this->whyClosed($lead->fresh()));
        }

        return redirect()->route('marketplace.leads.show', $lead)
            ->with('success', __('cabinet.lead_yours'));
    }

    public function update(Request $request, Lead $lead): RedirectResponse
    {
        $this->authorizeInbox();
        $company = auth()->user()->company;
        abort_unless($lead->company_id === $company->id, 404);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Lead::STATUSES))],
            'assigned_user_id' => ['nullable', Rule::in($this->team($company)->pluck('id')->push($lead->assigned_user_id)->filter()->all())],
            'reply' => ['nullable', 'string', 'max:1000'],
        ], [], ['reply' => __('track.reply')]);

        $reply = trim((string) ($data['reply'] ?? '')) ?: null;
        $answered = $reply !== null && $reply !== $lead->reply;
        if ($answered && $data['status'] === 'new') {
            $data['status'] = 'in_progress';   // an answer is a reaction
        }

        $closing = in_array($data['status'], ['won', 'lost', 'spam'], true);
        $lead->update([
            'status' => $data['status'],
            'assigned_user_id' => $data['assigned_user_id'] ?? null,
            // First move out of "new" = the dealer reacted (response time in the statistics).
            'accepted_at' => $lead->accepted_at ?? ($data['status'] !== 'new' ? now() : null),
            'closed_at' => $closing ? ($lead->closed_at ?? now()) : null,
            'reply' => $reply,
            'replied_at' => $answered ? now() : ($reply ? $lead->replied_at : null),
        ]);

        if ($data['status'] !== 'spam') {
            $dealer = ['dealer' => $company->displayName()];
            if ($lead->wasChanged('status') && $data['status'] === 'lost') {
                $lead->tellBuyer($lead->canPassOn() ? 'refused' : 'closed', $dealer, $answered ? $reply : null);
            } elseif ($answered) {
                $lead->tellBuyer('answered', $dealer, $reply, $company->phone);
            }
        }

        // A colleague who was just given the request hears about it.
        if ($lead->wasChanged('assigned_user_id') && $lead->assigned_user_id && $lead->assigned_user_id !== $request->user()->id) {
            $lead->assignedUser()->first()?->notify(new NewLead($lead));
        }

        return redirect()->route('marketplace.leads.show', $lead)->with('success', __('cabinet.saved'));
    }

    /** Owner and employees who may see requests. */
    private function team(Company $company): Collection
    {
        return $company->users()->whereIn('role', ['owner', 'user'])->get()
            ->filter(fn (User $u) => $u->hasPermission('view_leads'))->values();
    }

    private function whyClosed(Lead $lead): string
    {
        return $lead->isOpenRegionRequest() && ! auth()->user()->company->subscriptionActive()
            ? __('requests.subscription_ended')
            : __('cabinet.lead_taken');
    }
}
