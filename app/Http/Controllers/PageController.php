<?php

namespace App\Http\Controllers;

use App\Models\HomeContent;
use App\Models\PartnerTerm;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function about(): View
    {
        $content = HomeContent::current();

        return view('pages.about', compact('content'));
    }

    public function contact(): View
    {
        return view('pages.contact');
    }

    /** Public partnership terms: current version, or an older published one via ?v=. */
    public function partnerTerms(Request $request): View
    {
        $current = PartnerTerm::current();
        $version = $this->searchTerm($request, 'v');
        $term = $version !== ''
            ? PartnerTerm::published()->with('translations')->where('version', $version)->first()
            : $current;

        abort_unless($term, 404);

        $versions = PartnerTerm::published()->latest('published_at')->get(['id', 'version', 'published_at']);

        return view('pages.partner-terms', compact('term', 'current', 'versions'));
    }
}
