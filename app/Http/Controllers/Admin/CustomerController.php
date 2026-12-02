<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Region;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Buyer contacts collected by the site chat and the Telegram bot. */
class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $customers = $this->query($request)->with('region.translation')->latest()->paginate(50)->withQueryString();

        $byRegion = Customer::query()
            ->selectRaw('region_id, count(*) as total')
            ->groupBy('region_id')
            ->pluck('total', 'region_id');

        return view('admin.customers.index', [
            'customers' => $customers,
            'regions' => Region::with('translation')->whereHas('country', fn ($q) => $q->where('code', 'UZ'))->get()
                ->sortBy(fn ($r) => $r->translation?->name),
            'byRegion' => $byRegion,
            'stats' => [
                'total' => Customer::count(),
                'week' => Customer::where('created_at', '>=', now()->subDays(7))->count(),
                'telegram' => Customer::whereNotNull('telegram_chat_id')->count(),
                'verified' => Customer::where('phone_verified', true)->count(),
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $rows = $this->query($request)->with('region.translation', 'country.translation')->latest()->cursor();

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Excel: UTF-8 BOM
            fputcsv($out, ['ID', 'Ism', 'Familiya', 'Telefon', 'Tasdiqlangan', 'Davlat', 'Viloyat', 'Til', 'Manba', 'Telegram', 'Xabarlar', 'Yaratilgan', 'Oxirgi faollik']);
            foreach ($rows as $c) {
                fputcsv($out, [
                    $c->id, self::cell($c->first_name), self::cell($c->last_name), $c->phone, $c->phone_verified ? 'ha' : "yo'q",
                    $c->country?->translation?->name, $c->region?->translation?->name, $c->lang, $c->source,
                    $c->telegram_chat_id ? 'ha' : "yo'q", $c->messages_count,
                    $c->created_at?->format('Y-m-d H:i'), $c->last_seen_at?->format('Y-m-d H:i'),
                ]);
            }
            fclose($out);
        }, 'mijozlar-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Names are typed by visitors: neutralise spreadsheet formulas (=, +, -, @). */
    private static function cell(?string $value): ?string
    {
        return $value !== null && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }

    private function query(Request $request): Builder
    {
        $q = $this->searchTerm($request);

        return Customer::query()
            ->when(is_numeric($request->query('region')), fn ($b) => $b->where('region_id', (int) $request->query('region')))
            ->when(in_array($request->query('source'), ['web', 'telegram'], true), fn ($b) => $b->where('source', $request->query('source')))
            ->when($q, fn ($b) => $b->where(fn ($w) => $w->where('first_name', 'like', "%{$q}%")
                ->orWhere('last_name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")));
    }
}
