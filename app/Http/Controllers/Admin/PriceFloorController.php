<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanyProduct;
use App\Services\Pricing;
use Illuminate\View\View;

/**
 * Dealers whose current buyer-facing retail price is below the model's floor.
 * New prices are blocked at save time; this catches prices set before a floor
 * existed or changed, and USD prices after a rate change.
 */
class PriceFloorController extends Controller
{
    public function index(): View
    {
        $violations = CompanyProduct::query()
            ->whereHas('product', fn ($q) => $q->whereNotNull('min_price'))
            ->whereHas('company', fn ($q) => $q->where('status', 'approved'))
            ->with([
                'product.translations',
                'company:id,name,brand,slug,vat_status',
                'company.rate',
                'prices' => fn ($q) => $q->where('type', 'retail'),
            ])
            ->get()
            ->map(function (CompanyProduct $cp) {
                $retail = $cp->prices->first();
                $price = $retail ? Pricing::publicPrice($retail->value, $retail->currency, $cp->company->vat_status, $cp->company->rate) : null;

                return $price !== null && $price < $cp->product->min_price
                    ? ['item' => $cp, 'price' => $price, 'floor' => $cp->product->min_price,
                        'gap' => round(($cp->product->min_price - $price) / $cp->product->min_price * 100, 1)]
                    : null;
            })
            ->filter()
            ->sortByDesc('gap')
            ->values();

        $floorsSet = \App\Models\Product::whereNotNull('min_price')->count();
        $usdRate = Pricing::usdRate();

        return view('admin.price-floor.index', compact('violations', 'floorsSet', 'usdRate'));
    }
}
