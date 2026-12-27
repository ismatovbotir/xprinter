<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Every buyer request on the platform, including region requests nobody accepted yet. */
class LeadController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->query('filter');

        $leads = Lead::with(['company:id,name,brand', 'product:id,model_number', 'region.translations'])
            ->when($filter === 'unclaimed', fn ($q) => $q->where('type', 'region')->whereNull('company_id'))
            ->when(in_array($filter, array_keys(Lead::STATUSES), true), fn ($q) => $q->where('status', $filter))
            ->latest()
            ->paginate(50)
            ->withQueryString();

        $stats = [
            'total' => Lead::count(),
            'week' => Lead::where('created_at', '>=', now()->subDays(7))->count(),
            'unclaimed' => Lead::where('type', 'region')->whereNull('company_id')->count(),
            'won' => Lead::where('status', 'won')->count(),
        ];

        return view('admin.leads.index', compact('leads', 'stats', 'filter'));
    }
}
