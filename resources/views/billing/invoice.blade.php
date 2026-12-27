{{-- Printable bill, for the admin and for the company's owner. Not a tax document (ЭСФ). --}}
@php $sum = \App\Services\Pricing::format($invoice->amount).' '.__('billing.sum'); @endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex">
  <title>{{ __('billing.invoice_no', ['number' => $invoice->number]) }}</title>
  @vite('resources/css/admin.css')
</head>
<body class="bg-bg-soft! p-4 text-ink sm:p-8 print:bg-white! print:p-0">
  <main class="mx-auto max-w-3xl rounded-2xl border border-line bg-white p-6 sm:p-10 print:border-0 print:p-0">
    <div class="mb-8 flex flex-wrap items-start justify-between gap-4">
      <div>
        <h1 class="m-0 text-2xl font-bold">{{ __('billing.invoice_no', ['number' => $invoice->number]) }}</h1>
        <p class="m-0 mt-1 text-sm text-muted">{{ $invoice->created_at->format('d.m.Y') }} · Xprinter.uz</p>
      </div>
      <button type="button" onclick="print()" class="btn btn-primary print:hidden">{{ __('billing.print') }}</button>
    </div>

    @if($invoice->status !== 'open')
    <p class="mb-6 mt-0 inline-block rounded-full border border-line bg-bg-soft px-4 py-1.5 text-sm font-semibold">{{ __('billing.status_'.$invoice->status) }}</p>
    @endif

    <div class="mb-8 grid gap-6 text-sm sm:grid-cols-2">
      <div><div class="mb-1 text-xs font-semibold text-muted">{{ __('billing.payee') }}</div><div class="whitespace-pre-line">{{ $settings->payment_details ?: __('billing.no_details') }}</div></div>
      <div><div class="mb-1 text-xs font-semibold text-muted">{{ __('billing.payer') }}</div>{{ $invoice->company->name }}@if($invoice->company->inn)<br>{{ __('billing.inn') }}: {{ $invoice->company->inn }}@endif</div>
    </div>

    <table class="w-full border-collapse text-sm">
      <thead><tr class="border-y border-line text-left"><th class="py-3">{{ __('billing.service') }}</th><th class="py-3 text-right">{{ __('billing.months') }}</th><th class="py-3 text-right">{{ __('billing.amount') }}</th></tr></thead>
      <tbody><tr class="border-b border-line"><td class="py-3">{{ __('billing.service_name', ['site' => 'Xprinter.uz']) }}</td><td class="py-3 text-right tabular-nums">{{ $invoice->months }}</td><td class="whitespace-nowrap py-3 text-right tabular-nums">{{ $sum }}</td></tr></tbody>
      <tfoot><tr><td colspan="2" class="py-4 text-right font-bold">{{ __('billing.total') }}</td><td class="whitespace-nowrap py-4 text-right text-lg font-bold tabular-nums">{{ $sum }}</td></tr></tfoot>
    </table>

    <p class="mb-0 mt-6 text-sm text-ink-soft">{{ __('billing.pay_by', ['date' => $invoice->due_on->format('d.m.Y')]) }}<br>{{ __('billing.purpose', ['number' => $invoice->number]) }}</p>
  </main>
</body>
</html>
