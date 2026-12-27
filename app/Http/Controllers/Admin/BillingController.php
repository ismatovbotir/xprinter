<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Invoice;
use App\Models\SiteSetting;
use App\Models\SubscriptionPayment;
use App\Services\Billing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Who pays, who has to pay, bills and payments. Money itself moves outside the platform. */
class BillingController extends Controller
{
    public const TABS = ['companies' => 'Kompaniyalar', 'invoices' => 'Hisoblar', 'payments' => "To'lovlar"];

    public const FILTERS = ['' => 'Barchasi', 'ending' => '7 kunda tugaydi', 'expired' => 'Muddati tugagan', 'trial' => 'Bepul davr', 'active' => "To'langan", 'not_started' => 'Boshlanmagan'];

    public function index(Request $request): View
    {
        $tab = array_key_exists($request->query('tab'), self::TABS) ? $request->query('tab') : 'companies';
        $filter = array_key_exists((string) $request->query('status'), self::FILTERS) ? (string) $request->query('status') : '';
        $search = trim($request->string('q')->value());
        $price = SiteSetting::current()->subscriptionPrice();

        // The status is worked out from dates in PHP; approved companies are few enough to load at once.
        $all = Company::where('status', 'approved')->with(['invoices' => fn ($q) => $q->where('status', 'open')])
            ->withSum('subscriptionPayments as paid_total', 'amount')->get()
            ->sortBy(fn (Company $c) => $c->activeUntil()?->timestamp ?? PHP_INT_MAX);
        $matches = fn (Company $c, string $f) => match ($f) {
            '' => true,
            'ending' => $c->subscriptionActive() && $c->daysLeft() !== null && $c->daysLeft() <= 7,
            default => $c->subscriptionStatus() === $f,
        };
        $counts = collect(self::FILTERS)->map(fn ($label, $f) => $all->filter(fn ($c) => $matches($c, $f))->count());
        $companies = $all->filter(fn (Company $c) => $matches($c, $filter)
            && ($search === '' || str_contains(mb_strtolower("{$c->name} {$c->brand} {$c->inn}"), mb_strtolower($search))));

        $month = $this->month($request);
        $monthPayments = $this->payments($month);
        $open = Invoice::where('status', 'open');

        return view('admin.billing.index', [
            'tab' => $tab, 'filter' => $filter, 'search' => $search, 'price' => $price, 'month' => $month,
            'counts' => $counts, 'companies' => $companies,
            'invoices' => $tab === 'invoices' ? Invoice::with('company')->orderByRaw("CASE WHEN status = 'open' THEN 0 ELSE 1 END")->latest('id')->paginate(30)->withQueryString() : null,
            'payments' => $tab === 'payments' ? $monthPayments->get() : null,
            'lastPayments' => SubscriptionPayment::valid()->selectRaw('MAX(id) as id')->groupBy('company_id')->pluck('id')->all(),
            'tiles' => [
                ['Shu oyda tushdi', $this->payments(now()->startOfMonth())->valid()->sum('amount'), "so'm"],
                ["To'lanmagan hisoblar", (clone $open)->sum('amount'), "so'm · ".(clone $open)->count().' ta'],
                ['30 kunda kutilmoqda', $all->filter(fn ($c) => $c->subscriptionActive() && $c->daysLeft() !== null && $c->daysLeft() <= 30)->count() * $price, "so'm, bir oylik narxda"],
                ['Muddati tugagan', $counts['expired'], 'kompaniya'],
            ],
        ]);
    }

    public function issue(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'company_id' => ['required', \Illuminate\Validation\Rule::exists('companies', 'id')->where('status', 'approved')],
            'months' => ['required', 'integer', 'min:1', 'max:24'],
            'amount' => ['required', 'integer', 'min:1', 'max:1000000000'],
        ]);
        $company = Company::findOrFail($data['company_id']);
        $invoice = Billing::issue($company, (int) $data['months'], (int) $data['amount']);

        return redirect()->route('admin.billing.index', ['tab' => 'invoices'])
            ->with('success', "Hisob № {$invoice->number} yaratildi: {$company->displayName()}.");
    }

    public function show(Invoice $invoice): View
    {
        return view('billing.invoice', ['invoice' => $invoice->load('company'), 'settings' => SiteSetting::current()]);
    }

    public function cancelInvoice(Invoice $invoice): RedirectResponse
    {
        $done = Invoice::whereKey($invoice->id)->where('status', 'open')->update(['status' => 'cancelled']);

        return back()->with($done ? 'success' : 'error', $done ? "Hisob № {$invoice->number} bekor qilindi." : "Faqat to'lanmagan hisobni bekor qilish mumkin.");
    }

    public function cancelPayment(Request $request, SubscriptionPayment $payment): RedirectResponse
    {
        return Billing::cancelPayment($payment, $request->user())
            ? back()->with('success', "To'lov bekor qilindi, obuna muddati qaytarildi.")
            : back()->with('error', "Faqat kompaniyaning oxirgi to'lovini bekor qilish mumkin.");
    }

    public function settings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subscription_price' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'payment_details' => ['nullable', 'string', 'max:2000'],
        ]);
        $settings = SiteSetting::query()->firstOrCreate(['id' => 1]);
        $old = $settings->subscriptionPrice();
        $settings->update($data);
        SiteSetting::forgetCache();
        if ($old !== (int) $data['subscription_price']) {
            activity('subscription')->causedBy($request->user())->performedOn($settings)
                ->withProperties(['from' => $old, 'to' => (int) $data['subscription_price']])->log('price changed');
        }

        return redirect()->route('admin.billing.index')->with('success', "Obuna narxi va rekvizitlar saqlandi.");
    }

    public function export(Request $request): StreamedResponse
    {
        $month = $this->month($request);

        return response()->streamDownload(function () use ($month) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // Excel: UTF-8 BOM
            fputcsv($out, ["To'lov sanasi", 'Kompaniya', 'INN', 'Oylar', "Summa (so'm)", 'Usul', 'Davr boshi', 'Davr oxiri', 'Izoh', 'Holat']);
            foreach ($this->payments($month)->get() as $p) {
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'".$v : $v, [
                    $p->paid_on?->format('d.m.Y'), $p->company->displayName(), $p->company->inn, $p->months, $p->amount,
                    SubscriptionPayment::METHODS[$p->method] ?? $p->method, $p->period_from->format('d.m.Y'), $p->period_to->format('d.m.Y'),
                    (string) $p->note, $p->cancelled_at ? 'bekor qilingan' : '',
                ]));
            }
            fclose($out);
        }, 'tolovlar-'.$month->format('Y-m').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function month(Request $request): Carbon
    {
        $value = $request->string('month')->value();

        return preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $value) ? Carbon::parse($value.'-01') : now()->startOfMonth();
    }

    private function payments(Carbon $month)
    {
        return SubscriptionPayment::with('company', 'recorder')
            ->whereDate('paid_on', '>=', $month->toDateString())
            ->whereDate('paid_on', '<=', $month->copy()->endOfMonth()->toDateString())
            ->orderByDesc('paid_on')->orderByDesc('id');
    }
}
