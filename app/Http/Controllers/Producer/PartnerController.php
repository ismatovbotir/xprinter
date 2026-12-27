<?php

namespace App\Http\Controllers\Producer;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\Request;

class PartnerController extends Controller
{
    public function index()
    {
        $partners = Company::where('status', 'approved')
            ->select('id', 'manufacturer_status', 'types', 'created_at')
            ->withCount('users')
            ->orderByRaw("CASE manufacturer_status WHEN 'authorized_distributor' THEN 0 WHEN 'authorized_partner' THEN 1 ELSE 2 END")
            ->orderBy('created_at')
            ->get();

        return view('producer.partners.index', compact('partners'));
    }

    public function updateStatus(Request $request, Company $company)
    {
        // Only companies the producer can see in the list (approved), not pending or rejected ones.
        abort_unless($company->status === 'approved', 404);

        $data = $request->validate([
            'manufacturer_status' => ['required', 'in:none,authorized_partner,authorized_distributor'],
        ]);

        $company->update($data);

        return back()->with('success', __('producer.badge_saved', [
            'code' => $company->anonymousCode(), 'badge' => __('producer.badge_'.$company->manufacturer_status),
        ]));
    }
}
