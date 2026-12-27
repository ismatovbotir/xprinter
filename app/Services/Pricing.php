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
 * USD is converted with the company's own rate while it is valid (then rounded by its rule),
 * otherwise with the platform rate; VAT payers add 12% VAT.
 * The price floor (products.min_price) is compared against that same buyer price.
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
     * @param  Rate|null  $own  the company's own rate; ignored once expired and for UZS prices
     */
    public static function publicPrice(int $value, string $currency, string $vatStatus, ?Rate $own = null): ?int
    {
        $own = $currency === 'usd' && $own?->isActive() ? $own : null;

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
     * Smallest net price (in the dealer's currency) that still satisfies the floor,
     * or null when there is no floor or it can't be checked.
     */
    public static function minimumAllowed(Product $product, string $currency, string $vatStatus, ?Rate $own = null): ?int
    {
        if (! $product->min_price) {
            return null;
        }

        if ($currency === 'usd' && $own?->isActive()) {
            // Rounding has no exact inverse: start safely below the answer and step up by 1 USD.
            $perUsd = $own->rate * ($vatStatus === 'payer' ? 1 + self::VAT_RATE : 1);
            $usd = max(1, (int) floor(($product->min_price - 2 * $own->round_to) / $perUsd));
            while (self::publicPrice($usd, 'usd', $vatStatus, $own) < $product->min_price) {
                $usd++;
            }

            return $usd;
        }

        $min = $product->min_price / ($vatStatus === 'payer' ? 1 + self::VAT_RATE : 1);

        if ($currency === 'usd') {
            $rate = self::usdRate();
            if (! $rate) {
                return null;
            }
            $min /= $rate;
        }

        return (int) ceil(round($min, 4));
    }

    /** Smallest allowed net retail price per currency, for the hint in the dealer's price form. */
    public static function floors(Product $product, string $vatStatus, ?Rate $own = null): array
    {
        return [
            'uzs' => self::minimumAllowed($product, 'uzs', $vatStatus),
            'usd' => self::minimumAllowed($product, 'usd', $vatStatus, $own),
        ];
    }

    /** True when the buyer price is below the model's floor. */
    public static function violatesFloor(Product $product, int $value, string $currency, string $vatStatus, ?Rate $own = null): bool
    {
        $min = self::minimumAllowed($product, $currency, $vatStatus, $own);

        return $min !== null && $value < $min;
    }

    /**
     * Every approved dealer's retail offer for one product, in stock first, then cheapest.
     *
     * @return Collection<int, array{company: Company, price: ?int, vat: bool, available: bool, quantity: ?int}>
     */
    public static function offersFor(Product $product): Collection
    {
        return CompanyProduct::query()
            ->where('product_id', $product->id)
            ->whereHas('company', fn ($q) => $q->listed())   // approved + subscription not expired
            ->with([
                'prices' => fn ($q) => $q->where('type', 'retail'),
                'company' => fn ($q) => $q->select(['id', 'name', 'brand', 'slug', 'logo', 'phone', 'vat_status', 'manufacturer_status'])
                    ->with(['addresses.city.translations', 'rate']),
            ])
            ->get()
            ->map(function (CompanyProduct $cp) {
                $retail = $cp->prices->first();

                return [
                    'company' => $cp->company,
                    'price' => $retail ? self::publicPrice($retail->value, $retail->currency, $cp->company->vat_status, $cp->company->rate) : null,
                    'vat' => $cp->company->vat_status === 'payer',
                    'available' => (bool) $cp->is_available,
                    'quantity' => $cp->quantity,
                ];
            })
            ->sortBy([
                fn ($a, $b) => $b['available'] <=> $a['available'],
                fn ($a, $b) => ($a['price'] ?? PHP_INT_MAX) <=> ($b['price'] ?? PHP_INT_MAX),
            ])
            ->values();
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
            ->leftJoin('prices as p', fn ($j) => $j->on('p.company_product_id', '=', 'cp.id')->where('p.type', 'retail'))
            ->where('c.status', 'approved')
            ->where(fn ($q) => Company::whereSubscriptionActive($q, 'c'))
            ->where('cp.is_available', true)
            ->whereIn('cp.product_id', $productIds)
            ->get(['cp.product_id', 'p.value', 'p.currency', 'c.vat_status', 'cp.company_id']);

        $ownRates = Rate::where('expires_at', '>', now())
            ->whereIn('company_id', $rows->where('currency', 'usd')->pluck('company_id')->unique())
            ->get()->keyBy('company_id');

        $out = [];
        foreach ($rows->groupBy('product_id') as $productId => $group) {
            $prices = $group
                ->filter(fn ($r) => $r->value !== null)
                ->map(fn ($r) => self::publicPrice((int) $r->value, $r->currency, $r->vat_status, $ownRates->get($r->company_id)))
                ->filter();

            $out[$productId] = ['from' => $prices->min(), 'dealers' => $group->count()];
        }

        return $out;
    }

    /** "1 250 000" — thousands separated by spaces. */
    public static function format(int $value): string
    {
        return number_format($value, 0, '', ' ');
    }
}
