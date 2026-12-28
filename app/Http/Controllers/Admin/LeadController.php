<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\SiteSetting;
use App\Services\Leads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Every buyer request on the platform, including region requests nobody accepted yet. */
class LeadController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->query('filter');

        $leads = Lead::with(['company:id,name,brand', 'product:id,model_number', 'region.translations'])
            ->when($filter === 'unclaimed', fn ($q) => $q->where('type', 'region')->whereNull('company_id'))
            ->when($filter === 'platform', fn ($q) => $q->where('type', 'platform'))
            ->when(in_array($filter, array_keys(Lead::STATUSES), true), fn ($q) => $q->where('status', $filter))
            ->latest()
            ->paginate(50)
            ->withQueryString();

        $stats = [
            'total' => Lead::count(),
            'week' => Lead::where('created_at', '>=', now()->subDays(7))->count(),
            'platform' => Lead::where('type', 'platform')->where('status', 'new')->count(),
            'unclaimed' => Lead::where('type', 'region')->whereNull('company_id')->count(),
            'won' => Lead::where('status', 'won')->count(),
        ];

        return view('admin.leads.index', compact('leads', 'stats', 'filter'));
    }

    /** Only requests addressed to the platform are answered here; the others belong to dealers. */
    public function show(Lead $lead): View
    {
        abort_unless($lead->isForPlatform(), 404);

        return view('admin.leads.show', ['lead' => $lead->load(['product.category', 'region.translations'])]);
    }

    public function update(Request $request, Lead $lead, Leads $leads): RedirectResponse
    {
        abort_unless($lead->isForPlatform(), 404);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Lead::STATUSES))],
            'reply' => ['nullable', 'string', 'max:1000'],
        ]);
        $leads->answer($lead, $data, SiteSetting::current()->phone);

        return redirect()->route('admin.leads.show', $lead)->with('success', 'Saqlandi');
    }
}
