<?php

namespace App\Http\Controllers\Producer;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\Region;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $dealerCount     = Company::where('status', 'approved')->count();
        $pendingCount    = Company::where('status', 'pending')->count();

        $serialTotal     = ProductSerial::count();
        $serialAvailable = ProductSerial::where('status', 'available')->count();
        $serialSold      = ProductSerial::where('status', 'sold')->count();
        $serialRegistered= ProductSerial::where('status', 'registered')->count();

        $productCount    = Product::printers()->count();

        // Totals only, never which company.
        $byType = collect(['retail', 'partner', 'service'])->mapWithKeys(fn ($type) => [
            $type => Company::where('status', 'approved')->whereJsonContains('types', $type)->count(),
        ]);
        // A dealer with addresses in two regions counts in both.
        $regionIds = Company::where('status', 'approved')->with('addresses.city:id,region_id')->get(['id'])
            ->map(fn ($company) => $company->addresses->pluck('city.region_id')->filter()->unique()->values());
        $counts = $regionIds->flatten()->countBy();
        $byRegion = Region::with('translations')->get()
            ->map(fn ($region) => [
                'name' => ($region->translations->firstWhere('lang', app()->getLocale()) ?? $region->translations->first())?->name ?? '—',
                'count' => $counts->get($region->id, 0),
            ])->sortBy([['count', 'desc'], ['name', 'asc']])->values();
        $noRegion = $regionIds->filter->isEmpty()->count();
        $serialClaims = ProductSerial::where('status', 'warranty_claim')->count();

        return view('producer.dashboard', compact(
            'dealerCount', 'byRegion', 'noRegion', 'pendingCount',
            'serialTotal', 'serialAvailable', 'serialSold', 'serialRegistered',
            'productCount', 'byType', 'serialClaims'
        ));
    }
}
