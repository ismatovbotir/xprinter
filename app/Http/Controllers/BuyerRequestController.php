<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\Region;
use App\Services\BuyerRequests;
use App\Services\Leads;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** The buyer's own requests: status, who took it, the answer. No account; the secret link is the key. */
class BuyerRequestController extends Controller
{
    /** Requests sent from this browser. */
    public function index(Request $request): Response
    {
        return $this->private(response()->view('requests.index', ['items' => BuyerRequests::fromBrowser($request)]));
    }

    public function show(string $token): Response
    {
        $item = BuyerRequests::find($token) ?? abort(404);
        $item->load(['product.category', 'region.translations', 'company.addresses.city.translations']);

        return $this->private(response()->view('requests.show', [
            'item' => $item,
            'isLead' => $item instanceof Lead,
            'regions' => $item instanceof Lead && $item->canPassOn() ? $this->regions() : collect(),
        ]));
    }

    /** No answer or a refusal: the same request goes to every dealer in the chosen region. */
    public function passOn(Request $request, string $token, Leads $leads): RedirectResponse
    {
        $lead = Lead::findByToken($token) ?? abort(404);
        $data = $request->validate(['region_id' => ['required', 'integer', 'exists:regions,id']], [], ['region_id' => __('leads.region')]);

        return redirect()->route('requests.show', $token)
            ->with($leads->passOn($lead, (int) $data['region_id']) ? ['passed' => true] : []);
    }

    private function regions()
    {
        return Region::with('translations')->get()->mapWithKeys(fn ($r) => [$r->id => ($r->translations->firstWhere('lang', app()->getLocale())
            ?? $r->translations->firstWhere('lang', 'uz'))?->name ?? "#{$r->id}"])->sort();
    }

    /** Personal data: never kept by the browser or a proxy. */
    private function private(Response $response): Response
    {
        return $response->header('Cache-Control', 'no-store, private');
    }
}
