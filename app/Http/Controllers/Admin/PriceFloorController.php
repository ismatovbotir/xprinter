<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanyProduct;
use App\Services\Pricing;
use Illuminate\View\View;

/**
 * Offers cheaper for the buyer than the model's minimal price. Only a report for the super admin:
 * dealers set any price and never see the minimum.
 */
class PriceFloorController extends Controller
{
    public function index(): View
    {
        $offers = CompanyProduct::query()
            ->whereHas('product', fn ($q) => $q->whereNotNull('min_price'))
            ->whereHas('company', fn ($q) => $q->where('status', 'approved'))
            ->with([
                'product.translations',
                'company:id,name,brand,slug,vat_status', 'company.rate', 'prices', 'unitPrices.unit', 'variantValues.parameter', 'variantValues.parameterValue.translations',
            ])
            ->get()
            ->flatMap(fn (CompanyProduct $cp) => Pricing::unitOffers($cp)
                ->map(fn ($pack) => ['item' => $cp, 'unit' => $pack['unit']->label(), 'price' => $pack['price'], 'floor' => $cp->product->min_price * $pack['unit']->quantity])
                ->push(['item' => $cp, 'unit' => null, 'price' => $cp->showcase_price, 'floor' => $cp->product->min_price]))
            ->filter(fn ($row) => $row['price'] !== null && $row['price'] < $row['floor'])
            ->map(fn ($row) => $row + ['gap' => round(($row['floor'] - $row['price']) / $row['floor'] * 100, 1)])
            ->sortByDesc('gap')
            ->values();

        $floorsSet = \App\Models\Product::whereNotNull('min_price')->count();
        $usdRate = Pricing::usdRate();

        return view('admin.price-floor.index', compact('offers', 'floorsSet', 'usdRate'));
    }
}
