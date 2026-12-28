<?php

namespace App\Http\Controllers\Producer;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Notifications\ProducerDecision;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

class PartnerController extends Controller
{
    public function index()
    {
        $partners = Company::where('status', 'approved')
            ->select('id', 'manufacturer_status', 'types', 'created_at')
            ->withCount(['users', 'certificates'])
            ->orderByRaw("CASE manufacturer_status WHEN 'authorized_distributor' THEN 0 WHEN 'authorized_partner' THEN 1 ELSE 2 END")
            ->orderBy('created_at')
            ->get();

        return view('producer.partners.index', compact('partners'));
    }

    public function show(Company $company): View
    {
        abort_unless($company->status === 'approved', 404);

        return view('producer.partners.show', ['partner' => $company->load('certificates')]);
    }

    public function updateStatus(Request $request, Company $company)
    {
        // Only companies the producer can see in the list (approved), not pending or rejected ones.
        abort_unless($company->status === 'approved', 404);

        $data = $request->validate([
            'manufacturer_status' => ['required', 'in:none,authorized_partner,authorized_distributor'],
        ]);

        $company->update($data);
        if ($company->wasChanged('manufacturer_status')) {
            Notification::send($company->users()->where('role', 'owner')->get(), new ProducerDecision($company));
        }

        return back()->with('success', __('producer.badge_saved', [
            'code' => $company->anonymousCode(), 'badge' => __('producer.badge_'.$company->manufacturer_status),
        ]));
    }
}
