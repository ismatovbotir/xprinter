@extends('layouts.marketplace')
@section('title', __('billing.title'))

@php
  $sum = fn ($n) => \App\Services\Pricing::format((int) $n);
  $open = $invoices->firstWhere('status', 'open');
@endphp

@section('content')
<div class="page-header">
  <div>
    <div class="page-title">{{ __('billing.title') }}</div>
    <div class="page-subtitle">{{ __('billing.subtitle', ['price' => $sum($settings->subscriptionPrice())]) }}</div>
  </div>
</div>

@include('marketplace.partials.subscription-status', ['company' => $company, 'variant' => 'card'])

<div class="mb-5 grid items-start gap-4 lg:grid-cols-2">
  <section class="card">
    <div class="card-header"><div class="card-title">{{ __('billing.to_pay') }}</div></div>
    <div class="p-5">
      @if($open)
      <div class="text-3xl font-bold text-ink">{{ $sum($open->amount) }} {{ __('billing.sum') }}</div>
      <p class="mb-4 mt-1 text-sm text-muted">{{ __('billing.invoice_line', ['number' => $open->number, 'months' => $open->months, 'date' => $open->due_on->format('d.m.Y')]) }}</p>
      <a href="{{ route('marketplace.billing.invoices.show', $open) }}" target="_blank" class="btn btn-primary">{{ __('billing.open') }}</a>
      @else
      <p class="m-0 text-sm text-muted">{{ __('billing.nothing') }}</p>
      @endif
    </div>
  </section>
  <section class="card">
    <div class="card-header"><div class="card-title">{{ __('billing.details') }}</div></div>
    <div class="p-5 text-sm text-ink-soft">
      <div class="whitespace-pre-line">{{ $settings->payment_details ?: __('billing.no_details') }}</div>
      @if($settings->phone)<p class="mb-0 mt-3 text-muted">{{ __('subscription_notice.contact', ['phone' => $settings->phone]) }}</p>@endif
    </div>
  </section>
</div>

<section class="card">
  <div class="card-header"><div class="card-title">{{ __('billing.payments') }}</div></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>{{ __('billing.date') }}</th><th>{{ __('billing.amount') }}</th><th>{{ __('billing.period') }}</th><th>{{ __('billing.invoice') }}</th></tr></thead>
      <tbody>
        @forelse($payments as $p)
        <tr>
          <td class="tabular-nums">{{ ($p->paid_on ?? $p->created_at)->format('d.m.Y') }}</td>
          <td class="tabular-nums font-semibold text-ink">{{ $sum($p->amount) }} {{ __('billing.sum') }}</td>
          <td class="tabular-nums">{{ $p->period_from->format('d.m.Y') }} — {{ $p->period_to->format('d.m.Y') }}</td>
          <td>@if($bill = $invoices->firstWhere('payment_id', $p->id))<a href="{{ route('marketplace.billing.invoices.show', $bill) }}" target="_blank" class="font-mono">{{ $bill->number }}</a>@else — @endif</td>
        </tr>
        @empty
        <tr><td colspan="4" class="py-10! text-center text-muted">{{ __('billing.no_payments') }}</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</section>
@endsection
