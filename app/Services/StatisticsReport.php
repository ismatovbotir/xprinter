<?php

namespace App\Services;

use App\Models\Company;
use App\Models\CompanyProduct;
use App\Models\File;
use App\Models\Lead;
use App\Models\Product;
use App\Models\Region;
use App\Models\ServiceRequest;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Everything on /admin/statistics for one period. Days are Tashkent days; spam requests are left out. */
class StatisticsReport
{
    public const PERIODS = [7 => '7 kun', 30 => '30 kun', 90 => '90 kun', 365 => '1 yil'];

    private Carbon $from;

    private Carbon $to;

    /** First day with visit counters: earlier periods can't be compared. */
    public readonly ?string $since;

    public function __construct(public readonly int $days)
    {
        $this->to = now(PageViews::TIMEZONE)->endOfDay();
        $this->from = now(PageViews::TIMEZONE)->subDays($days - 1)->startOfDay();
        $first = DB::table('daily_stats')->min('date');
        $this->since = $first ? substr($first, 0, 10) : null;
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        $leads = $this->leads();

        return [
            'tiles' => $this->tiles($leads),
            'buyerFunnel' => $this->buyerFunnel($leads),
            'dealerFunnel' => $this->dealerFunnel(),
            'visitTrend' => $this->trend($this->stats('visit')->selectRaw('date, SUM(total) as n')->groupBy('date')->pluck('n', 'date')
                ->mapWithKeys(fn ($n, $date) => [substr($date, 0, 10) => (int) $n])),
            'leadTrend' => $this->trend($leads->countBy(fn ($l) => Carbon::parse($l->created_at, 'UTC')->setTimezone(PageViews::TIMEZONE)->toDateString())),
            'sources' => $this->top('source', 10),
            'devices' => $this->top('device', 5),
            'languages' => $this->top('lang', 5),
            'sections' => $this->top('section', 12),
            'searches' => $this->top('search'),
            'compared' => $this->top('compare'),
            'emptySearches' => $this->top('search_empty'),
            'helpSearches' => $this->top('help'),
            'emptyHelp' => $this->top('help_empty'),
            'downloads' => $this->downloads(),
            'leadSources' => $leads->countBy('source')->sortDesc()->all(),
            'products' => $this->products($leads),
            'regions' => $this->regions($leads),
            'dealers' => $this->dealers($leads),
            'repairs' => $this->repairs(),
        ];
    }

    /** Raw daily rows for Excel or a BI tool: [date, metric, subject, name, total]. */
    public function rows(): \Generator
    {
        $names = [
            'product' => Product::pluck('model_number', 'id'),
            'partner' => Company::get(['id', 'name', 'brand'])->mapWithKeys(fn (Company $c) => [$c->id => $c->displayName()]),
            'download' => File::pluck('name', 'id'),
        ];

        foreach ($this->stats()->orderBy('date')->orderBy('id')->cursor() as $r) {
            yield [substr($r->date, 0, 10), $r->metric, $r->subject, $names[$r->metric][$r->subject] ?? '', $r->total];
        }
        foreach ($this->views()->orderBy('date')->orderBy('id')->cursor() as $r) {
            yield [substr($r->date, 0, 10), $r->type.'_view', $r->subject_id, $names[$r->type][$r->subject_id] ?? '', $r->views];
        }
    }

    // ── Sources of data ──────────────────────────────────────

    private function stats(?string $metric = null, bool $previous = false): Builder
    {
        return DB::table('daily_stats')->whereBetween('date', $this->dates($previous))
            ->when($metric, fn ($q) => $q->where('metric', $metric));
    }

    private function views(bool $previous = false): Builder
    {
        return DB::table('page_views')->whereBetween('date', $this->dates($previous));
    }

    /** @return Collection<int, object> */
    private function leads(): Collection
    {
        return DB::table('leads')->whereBetween('created_at', $this->moments())->where('status', '!=', 'spam')
            ->get(['company_id', 'product_id', 'region_id', 'source', 'status', 'accepted_at', 'created_at']);
    }

    private function dates(bool $previous = false): array
    {
        $shift = $previous ? $this->days : 0;

        return [$this->from->copy()->subDays($shift)->toDateString(), $this->to->copy()->subDays($shift)->toDateString()];
    }

    /** The same period as UTC moments, for created_at columns. */
    private function moments(bool $previous = false): array
    {
        $shift = $previous ? $this->days : 0;

        return [$this->from->copy()->subDays($shift)->utc(), $this->to->copy()->subDays($shift)->utc()];
    }

    // ── Blocks ───────────────────────────────────────────────

    /** [label, value, previous (null = nothing to compare with), unit] */
    private function tiles(Collection $leads): array
    {
        $comparable = $this->since && $this->since <= $this->dates(true)[0];
        $between = fn (string $model, bool $prev = false) => $model::whereBetween('created_at', $this->moments($prev));
        $chat = fn (bool $prev) => (int) $this->stats(null, $prev)->whereIn('metric', ['chat', 'chat_empty'])->sum('total');
        $previousLeads = fn () => $between(Lead::class, true)->where('status', '!=', 'spam');

        return [
            ['Tashriflar', (int) $this->stats('visit')->sum('total'), $comparable ? (int) $this->stats('visit', true)->sum('total') : null, ''],
            ["Mahsulot ko'rishlari", (int) $this->views()->where('type', 'product')->sum('views'), (int) $this->views(true)->where('type', 'product')->sum('views'), ''],
            ["So'rovlar", $leads->count(), $previousLeads()->count(), ''],
            ['Sotildi', $leads->where('status', 'won')->count(), $previousLeads()->where('status', 'won')->count(), ''],
            ["Servis so'rovlari", $between(ServiceRequest::class)->count(), $between(ServiceRequest::class, true)->count(), ''],
            ['Chat savollari', $chat(false), $comparable ? $chat(true) : null, ''],
            ['Yangi kompaniyalar', $between(Company::class)->count(), $between(Company::class, true)->count(), ''],
            ["Obuna to'lovlari", (int) $between(SubscriptionPayment::class)->valid()->sum('amount'), (int) $between(SubscriptionPayment::class, true)->valid()->sum('amount'), "so'm"],
        ];
    }

    private function buyerFunnel(Collection $leads): array
    {
        return [
            'Saytga kirdi' => (int) $this->stats('visit')->sum('total'),
            'Mahsulotni ochdi' => (int) $this->stats('section')->where('subject', 'product')->sum('total'),
            "So'rov qoldirdi" => $leads->count(),
            'Diler javob berdi' => $leads->filter(fn ($l) => $l->accepted_at || $l->status !== 'new')->count(),
            'Sotildi' => $leads->where('status', 'won')->count(),
        ];
    }

    /** All time: companies are few, and one can take months to get from the first step to the last. */
    private function dealerFunnel(): array
    {
        $approved = fn () => Company::where('status', 'approved');

        return [
            "Ro'yxatdan o'tdi" => User::where('role', 'owner')->count(),
            "Kompaniya ma'lumotini yubordi" => Company::count(),
            'Tasdiqlandi' => $approved()->count(),
            "Mahsulot qo'shdi" => $approved()->has('companyProducts')->count(),
            "So'rov oldi" => $approved()->whereIn('id', Lead::whereNotNull('company_id')->select('company_id'))->count(),
            "Obuna uchun to'ladi" => $approved()->has('subscriptionPayments')->count(),
        ];
    }

    /** Days up to a month, then weeks, then months. */
    private function trend(Collection $byDate): array
    {
        $points = [];
        for ($day = $this->from->copy(); $day <= $this->to; $day->addDay()) {
            [$key, $label] = match (true) {
                $this->days <= 30 => [$day->toDateString(), $day->format('d.m')],
                $this->days <= 90 => [$day->format('o-W'), $day->format('d.m')],
                default => [$day->format('Y-m'), $day->format('m.Y')],
            };
            $points[$key] ??= ['label' => $label, 'value' => 0];
            $points[$key]['value'] += $byDate[$day->toDateString()] ?? 0;
        }

        return array_values($points);
    }

    /** @return array<string, int> */
    private function top(string $metric, int $limit = 10): array
    {
        return $this->stats($metric)->selectRaw('subject, SUM(total) as n')->groupBy('subject')
            ->orderByDesc('n')->orderBy('subject')->limit($limit)->pluck('n', 'subject')->map(fn ($n) => (int) $n)->all();
    }

    private function downloads(): array
    {
        $top = $this->top('download');
        $names = File::whereIn('id', array_keys($top))->pluck('name', 'id');

        return collect($top)->mapWithKeys(fn ($n, $id) => [($names[$id] ?? "#{$id}") => $n])->all();
    }

    private function products(Collection $leads): Collection
    {
        $views = $this->views()->where('type', 'product')->selectRaw('subject_id, SUM(views) as n')->groupBy('subject_id')->pluck('n', 'subject_id');
        $asked = $leads->whereNotNull('product_id')->countBy('product_id');
        $sellers = CompanyProduct::where('is_available', true)->whereIn('company_id', Company::listed()->select('id'))
            ->selectRaw('product_id, COUNT(DISTINCT company_id) as n')->groupBy('product_id')->pluck('n', 'product_id');

        return Product::whereIn('id', $views->keys()->merge($asked->keys())->unique())->get(['id', 'model_number'])
            ->map(fn (Product $p) => (object) [
                'id' => $p->id, 'name' => $p->model_number, 'views' => (int) ($views[$p->id] ?? 0),
                'leads' => $asked[$p->id] ?? 0, 'sellers' => (int) ($sellers[$p->id] ?? 0),
            ])->sortBy([['leads', 'desc'], ['views', 'desc']])->take(15)->values();
    }

    /** Demand (requests, repairs) next to supply (listed dealers) in every region. */
    private function regions(Collection $leads): Collection
    {
        $asked = $leads->whereNotNull('region_id')->countBy('region_id');
        $waiting = $leads->whereNotNull('region_id')->whereNull('company_id')->countBy('region_id');
        $repairs = ServiceRequest::whereBetween('created_at', $this->moments())->whereNotNull('region_id')
            ->selectRaw('region_id, COUNT(*) as n')->groupBy('region_id')->pluck('n', 'region_id');
        $dealers = DB::table('addresses')->join('cities', 'cities.id', '=', 'addresses.city_id')
            ->whereIn('addresses.company_id', Company::listed()->select('id'))
            ->selectRaw('cities.region_id, COUNT(DISTINCT addresses.company_id) as n')->groupBy('cities.region_id')->pluck('n', 'region_id');

        return Region::with('translation')->get()->map(fn (Region $r) => (object) [
            'name' => $r->translation?->name ?? "#{$r->id}", 'leads' => $asked[$r->id] ?? 0, 'waiting' => $waiting[$r->id] ?? 0,
            'repairs' => (int) ($repairs[$r->id] ?? 0), 'dealers' => (int) ($dealers[$r->id] ?? 0),
        ])->sortBy([['leads', 'desc'], ['repairs', 'desc'], ['dealers', 'desc'], ['name', 'asc']])->values();
    }

    private function dealers(Collection $leads): Collection
    {
        $views = $this->views()->where('type', 'partner')->selectRaw('subject_id, SUM(views) as n')->groupBy('subject_id')->pluck('n', 'subject_id');
        $byCompany = $leads->whereNotNull('company_id')->groupBy('company_id');

        return Company::where('status', 'approved')->withCount(['companyProducts' => fn ($q) => $q->select(DB::raw('count(distinct product_id)'))])->get()->map(function (Company $c) use ($views, $byCompany) {
            $own = $byCompany[$c->id] ?? collect();
            $hours = $own->whereNotNull('accepted_at')->map(fn ($l) => Carbon::parse($l->created_at)->diffInMinutes(Carbon::parse($l->accepted_at)) / 60);

            return (object) [
                'id' => $c->id, 'name' => $c->displayName(), 'products' => $c->company_products_count, 'views' => (int) ($views[$c->id] ?? 0),
                'leads' => $own->count(), 'waiting' => $own->where('status', 'new')->count(), 'won' => $own->where('status', 'won')->count(),
                'hours' => $hours->isEmpty() ? null : round($hours->median(), 1),
            ];
        })->sortBy([['leads', 'desc'], ['views', 'desc'], ['name', 'asc']])->take(20)->values();
    }

    private function repairs(): array
    {
        $all = ServiceRequest::with('product:id,model_number')->where('kind', 'repair')->whereBetween('created_at', $this->moments())
            ->get(['id', 'product_id', 'model_text', 'warranty', 'status', 'company_id', 'created_at', 'closed_at']);
        $days = $all->whereNotNull('closed_at')->map(fn ($r) => $r->created_at->diffInHours($r->closed_at) / 24);

        return [
            'total' => $all->count(),
            'waiting' => $all->whereNull('company_id')->count(),
            'warranty' => $all->where('warranty', 'yes')->count(),
            'days' => $days->isEmpty() ? null : round($days->median(), 1),
            'models' => $all->countBy(fn ($r) => $r->product?->model_number ?? ($r->model_text ?: "Noma'lum"))->sortDesc()->take(10)->all(),
            'statuses' => $all->countBy('status')->sortDesc()->all(),
        ];
    }
}
