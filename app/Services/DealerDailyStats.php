<?php

namespace App\Services;

use App\Models\Company;
use App\Models\Lead;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Numbers for the dealer's daily report, for one Tashkent calendar day. */
class DealerDailyStats
{
    /**
     * Product visits are visits to the shared product page of every model this dealer sells,
     * so dealers with the same model see the same number.
     */
    public static function for(Company $company, string $date): array
    {
        $views = DB::table('page_views')->where('date', $date);

        $byProduct = (clone $views)->where('type', 'product')
            ->whereIn('subject_id', $company->companyProducts()->where('is_available', true)->pluck('product_id')->map(fn ($id) => (string) $id))
            ->orderByDesc('views')->pluck('views', 'subject_id');

        $models = Product::whereIn('id', $byProduct->keys()->take(5))->pluck('model_number', 'id');

        $from = CarbonImmutable::parse($date, PageViews::TIMEZONE)->startOfDay();

        return [
            'date' => $from->format('d.m.Y'),
            'product_views' => (int) $byProduct->sum(),
            'top' => $byProduct->take(5)->mapWithKeys(fn ($n, $id) => [$models[$id] ?? "#{$id}" => (int) $n])->all(),
            'page_views' => (int) (clone $views)->where('type', 'partner')->where('subject_id', (string) $company->id)->value('views'),
            'leads' => Lead::where('company_id', $company->id)
                ->where('created_at', '>=', $from->utc())
                ->where('created_at', '<', $from->addDay()->utc())->count(),
            'waiting' => Lead::where('company_id', $company->id)->where('status', 'new')->count(),
            'region_open' => Lead::openForCompany($company)->count(),
        ];
    }

    /** Nothing happened and nothing waits: no report is sent. */
    public static function isEmpty(array $stats): bool
    {
        return ! ($stats['product_views'] || $stats['page_views'] || $stats['leads'] || $stats['waiting'] || $stats['region_open']);
    }
}
