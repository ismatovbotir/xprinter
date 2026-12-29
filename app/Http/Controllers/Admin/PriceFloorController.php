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
                'company:id,name,brand,slug,vat_status', 'company.rate', 'prices', 'unitPrices.unit',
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

        return view('admin.price-floor.index', compact('violations', 'floorsSet', 'usdRate'));
    }
}
