<?php

namespace App\Http\Controllers\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\PartnerTerm;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TermsController extends Controller
{
    public function show(Request $request): View
    {
        $company = $request->user()->company;
        $term = PartnerTerm::current();

        abort_unless($term, 404);

        return view('marketplace.terms.show', [
            'term' => $term,
            'accepted' => $company->agreements()->with(['term', 'user'])->latest('accepted_at')->get(),
            'needsAcceptance' => $company->needsTermsAcceptance(),
        ]);
    }

    public function accept(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isOwner(), 403);

        $term = PartnerTerm::current();
        abort_unless($term, 404);

        $request->validate(['version' => ['required', 'in:'.$term->version], 'agree' => ['accepted']],
            ['agree.accepted' => __('cabinet.terms_tick'),
                'version.in' => __('cabinet.terms_stale')]);

        $request->user()->company->acceptTerms($term, $request->user(), $request);

        return redirect()->route('marketplace.dashboard')->with('success', __('cabinet.terms_accepted', ['v' => $term->version]));
    }
}
