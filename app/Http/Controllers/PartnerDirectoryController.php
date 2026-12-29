<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Region;
use App\Services\PageViews;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Public directory of approved dealers, partners and service centers with a running subscription.
 * Shows only business-facing data — never INN, legal form, VAT status or prices.
 */
class PartnerDirectoryController extends Controller
{
    public const TYPES = ['retail', 'partner', 'service'];

    public function index(Request $request): View
    {
        $type     = in_array($request->query('type'), self::TYPES, true) ? $request->query('type') : null;
        $regionId = $request->integer('region') ?: null;
        $search   = $this->searchTerm($request, 'search');

        $partners = self::publicQuery()
            ->when($type, fn ($q) => $q->whereJsonContains('types', $type))
            ->when($regionId, fn ($q) => $q->whereHas('addresses.city', fn ($c) => $c->where('region_id', $regionId)))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('brand', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")))
            ->paginate(18)
            ->withQueryString();

        // Only regions that actually have a listed partner.
        $regions = Region::with('translations')
            ->whereHas('cities.addresses.company', fn ($q) => $q->listed())
            ->get();

        return view('partners.index', compact('partners', 'regions', 'type', 'regionId', 'search'));
    }

    public function show(Request $request, string $slug): View
    {
        // After the paid period the address keeps working (old links, search engines), without contacts and offers.
        $closed = Company::where('status', 'approved')->where('slug', $slug)->firstOrFail();
        if (! $closed->subscriptionActive()) {
            return view('partners.closed', ['partner' => $closed]);
        }

        $partner = self::publicQuery()
            ->with([
                'contacts',
                'companyProducts' => fn ($q) => $q->where('is_available', true)->whereHas('product', fn ($p) => $p->published())
                    ->with('product.translations', 'product.category.translations', 'product.category.parent', 'variantValues.parameter.translations', 'variantValues.parameterValue.translations'),
            ])
            ->where('slug', $slug)
            ->firstOrFail();

        PageViews::record($request, 'partner', $partner->id);

        return view('partners.show', compact('partner'));
    }

    /** Listed companies with the relations every public card needs, authorized ones first. */
    public static function publicQuery(): Builder
    {
        return Company::query()
            ->listed()
            ->select(['id', 'name', 'brand', 'slug', 'logo', 'phone', 'types', 'vat_status', 'manufacturer_status'])
            ->with(['addresses.city.translations', 'addresses.city.region.translations'])
            ->withCount(['companyProducts as products_count' => fn ($q) => $q->select(\Illuminate\Support\Facades\DB::raw('count(distinct product_id)'))->where('is_available', true)->whereHas('product', fn ($p) => $p->published())])
            ->orderByRaw("CASE manufacturer_status WHEN 'authorized_distributor' THEN 0 WHEN 'authorized_partner' THEN 1 ELSE 2 END")
            ->orderByRaw('COALESCE(brand, name)');
    }
}
