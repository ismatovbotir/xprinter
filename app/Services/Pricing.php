<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyProduct;
use App\Models\Product;
use App\Models\Rate;
use App\Models\SiteSetting;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Single source of truth for public dealer prices.
 *
 * Dealers store a net retail price in UZS or USD. Buyers always see sum:
 * USD is converted with the company's own rate if it has one (then rounded by its rule),
 * otherwise with the platform rate. An expired own rate stays in use until the owner updates it; VAT payers add 12% VAT.
 * The result is stored in company_products.showcase_price (refreshShowcase) and public pages read it from there.
 * products.min_price limits nobody: the super admin's report compares it with that same buyer price.
 */
class Pricing
{
    public const VAT_RATE = 0.12;

    public static function usdRate(): ?int
    {
        $rate = (int) SiteSetting::current()->usd_rate;

        return $rate > 0 ? $rate : null;
    }

    /**
     * Buyer-facing price in UZS, or null when a USD price can't be converted.
     *
     * @param  Rate|null  $own  the company's own rate, expired or not; ignored for UZS prices
     */
    public static function publicPrice(int $value, string $currency, string $vatStatus, ?Rate $own = null): ?int
    {
        $own = $currency === 'usd' ? $own : null;

        if ($currency === 'usd') {
            $rate = $own?->rate ?? self::usdRate();
            if (! $rate) {
                return null;
            }
            $value *= $rate;
        }

        $sum = $vatStatus === 'payer' ? $value * (1 + self::VAT_RATE) : $value;

        return $own ? $own->applyRounding($sum) : (int) round($sum);
    }

    /**
     * Recalculate the stored showcase price of the given items. Called from model events when a price,
     * the company's rate or VAT status or the platform rate changes.
     *
     * @param  \Illuminate\Database\Eloquent\Builder<CompanyProduct>  $items
     */
    public static function refreshShowcase(\Illuminate\Database\Eloquent\Builder $items): void
    {
        $items->with(['company.rate', 'prices' => fn ($q) => $q->where('type', 'retail')])
            ->chunkById(500, function ($chunk) {
                foreach ($chunk as $item) {
                    $retail = $item->prices->first();
                    $price = $retail && $item->company
                        ? self::publicPrice($retail->value, $retail->currency, $item->company->vat_status, $item->company->rate)
                        : null;

                    if ($price !== $item->showcase_price) {
                        // Derived value: no model events, audit entry or updated_at change.
                        CompanyProduct::whereKey($item->id)->toBase()->update(['showcase_price' => $price]);
                    }
                }
            });
    }

    /**
     * What buyers pay for a whole box, pallet and so on. Expects company.rate, prices and unitPrices.unit.
     *
     * @return Collection<int, array{unit: \App\Models\ProductUnit, value: int, price: ?int}>
     */
    public static function unitOffers(CompanyProduct $item, ?Rate $rate = null): Collection
    {
        $currency = $item->prices->firstWhere('type', 'retail')?->currency ?? 'uzs';

        return $item->unitPrices->sortBy('unit.quantity')->values()->map(fn ($p) => [
            'unit' => $p->unit,
            'value' => $p->retail,
            'price' => self::publicPrice($p->retail, $currency, $item->company->vat_status, $rate ?? $item->company->rate),
        ]);
    }

    /**
     * Every approved dealer's retail offers for one product, in stock first, then cheapest.
     * A dealer with several versions (USB, USB + LAN) has an offer for each.
     *
     * @return Collection<int, array{id: int, version: string, company: Company, price: ?int, vat: bool, available: bool, quantity: ?int, options: string[], units: Collection}>
     */
    public static function offersFor(Product $product): Collection
    {
        return CompanyProduct::query()
            ->where('product_id', $product->id)
            ->whereHas('company', fn ($q) => $q->listed())   // approved + subscription not expired
            ->with([
                'company' => fn ($q) => $q->select(['id', 'name', 'brand', 'slug', 'logo', 'phone', 'vat_status', 'manufacturer_status'])
                    ->with(['addresses.city.translations', 'addresses.city.region.translations', 'rate']),
                'prices', 'unitPrices.unit',
                'variantValues.parameter.translations', 'variantValues.parameterValue.translations',
            ])
            ->get()
            ->map(function (CompanyProduct $cp) {
                return [
                    'id' => $cp->id,
                    'version' => $cp->version(),
                    'company' => $cp->company,
                    'price' => $cp->showcase_price,
                    'vat' => $cp->company->vat_status === 'payer',
                    'available' => (bool) $cp->is_available,
                    'quantity' => $cp->quantity,
                    // What this dealer has: color, interface.
                    'options' => self::options($cp),
                    'units' => self::unitOffers($cp)->whereNotNull('price'),
                ];
            })
            ->sortBy([
                fn ($a, $b) => $b['available'] <=> $a['available'],
                fn ($a, $b) => ($a['price'] ?? PHP_INT_MAX) <=> ($b['price'] ?? PHP_INT_MAX),
            ])
            ->values();
    }

    /**
     * The same offers by dealer: its versions stay together, the first one in stock and cheapest.
     * Dealers in stock first, then by region and city, then by price. Without an address: last.
     *
     * @param  Collection  $offers  offersFor()
     * @return Collection<int, array{company: Company, places: string[], available: bool, price: ?int, offers: Collection}>
     */
    public static function byDealer(Collection $offers): Collection
    {
        return $offers->groupBy(fn ($o) => $o['company']->id)->map(fn (Collection $own) => [
            'company' => $own[0]['company'],
            'places' => $own[0]['company']->places(),
            'available' => $own[0]['available'],
            'price' => $own[0]['price'],
            'offers' => $own,
        ])->sortBy([
            fn ($a, $b) => $b['available'] <=> $a['available'],
            fn ($a, $b) => ($a['places'] === []) <=> ($b['places'] === []),
            fn ($a, $b) => ($a['places'][0] ?? '') <=> ($b['places'][0] ?? ''),
            fn ($a, $b) => ($a['price'] ?? PHP_INT_MAX) <=> ($b['price'] ?? PHP_INT_MAX),
        ])->values();
    }

    /**
     * Each location of a dealer is its own row: the buyer writes to a shop, not to a company.
     * A dealer without an address keeps one row. The order of byDealer() rules again, now by the row's own place.
     *
     * @param  Collection  $dealers  byDealer()
     * @return Collection<int, array{company: Company, address: ?\App\Models\Address, places: string[], available: bool, price: ?int, offers: Collection}>
     */
    public static function byLocation(Collection $dealers): Collection
    {
        return $dealers->flatMap(function (array $dealer) {
            $company = $dealer['company'];
            $name = fn ($model) => self::name($model);

            return $company->addresses->isEmpty()
                ? [$dealer + ['address' => null]]
                : $company->addresses->map(fn ($address) => [
                    'address' => $address,
                    'places' => array_values(array_filter([
                        implode(', ', array_unique(array_filter([$name($address->city?->region), $name($address->city)]))),
                        $company->addresses->count() > 1 ? $address->name : null,
                    ])),
                ] + $dealer)->all();
        })->sortBy([
            fn ($a, $b) => $b['available'] <=> $a['available'],
            fn ($a, $b) => ($a['places'] === []) <=> ($b['places'] === []),
            fn ($a, $b) => ($a['places'][0] ?? '') <=> ($b['places'][0] ?? ''),
            fn ($a, $b) => ($a['price'] ?? PHP_INT_MAX) <=> ($b['price'] ?? PHP_INT_MAX),
        ])->values();
    }

    /** What this dealer has, e.g. ["Color: White, Black", "Interface: USB"]. Expects variantValues with both translations. */
    public static function options(CompanyProduct $listing): array
    {
        return $listing->variantValues->groupBy('parameter_id')->map(fn ($values) => self::name($values->first()->parameter)
            .': '.$values->map(fn ($v) => self::name($v->parameterValue))->implode(', '))->values()->all();
    }

    private static function name($model): string
    {
        return (string) ($model?->translations->firstWhere('lang', app()->getLocale()) ?? $model?->translations->first())?->name;
    }

    /**
     * "From X sum" and dealer count for many products in one query.
     *
     * @param  array<int>  $productIds
     * @return array<int, array{from: ?int, dealers: int}>
     */
    public static function summaries(array $productIds): array
    {
        if (! $productIds) {
            return [];
        }

        $rows = DB::table('company_products as cp')
            ->join('companies as c', 'c.id', '=', 'cp.company_id')
            ->where('c.status', 'approved')
            ->where(fn ($q) => Company::whereSubscriptionActive($q, 'c'))
            ->where('cp.is_available', true)
            ->whereIn('cp.product_id', $productIds)
            ->get(['cp.product_id', 'cp.company_id', 'cp.showcase_price']);

        $out = [];
        foreach ($rows->groupBy('product_id') as $productId => $group) {
            $out[$productId] = ['from' => ($min = $group->min('showcase_price')) === null ? null : (int) $min, 'dealers' => $group->unique('company_id')->count()];
        }

        return $out;
    }

    /** "1 250 000" — thousands separated by spaces. */
    public static function format(int $value): string
    {
        return number_format($value, 0, '', ' ');
    }
}
