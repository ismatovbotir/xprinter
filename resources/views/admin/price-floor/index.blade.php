@extends('layouts.admin')
@section('title', 'Minimal narx buzilishlari')
@section('breadcrumb', 'Minimal narx')

@section('content')
@php $fmt = fn($v) => \App\Services\Pricing::format($v); @endphp

<div class="page-header">
  <div>
    <h1 class="page-title">Minimal narx buzilishlari</h1>
    <div class="page-subtitle">Xaridorga ko'rinadigan chakana narxi model uchun belgilangan minimal narxdan past bo'lgan dilerlar</div>
  </div>
</div>

<div class="card" style="margin-bottom:16px">
  <div style="padding:16px 20px;display:flex;gap:32px;flex-wrap:wrap">
    <div><div class="form-hint">Minimal narx belgilangan modellar</div><div style="font-family:'JetBrains Mono',monospace;font-size:20px;font-weight:700">{{ $floorsSet }}</div></div>
    <div><div class="form-hint">Buzilishlar</div><div style="font-family:'JetBrains Mono',monospace;font-size:20px;font-weight:700;color:{{ $violations->isEmpty() ? 'var(--green)' : 'var(--red)' }}">{{ $violations->count() }}</div></div>
    <div><div class="form-hint">USD kursi</div><div style="font-family:'JetBrains Mono',monospace;font-size:20px;font-weight:700">{{ $usdRate ? $fmt($usdRate) . " so'm" : '—' }}</div></div>
  </div>
  @unless($usdRate)
  <div style="padding:0 20px 16px;font-size:13px;color:var(--muted)">USD kursi kiritilmagan: dollardagi narxlar tekshirilmaydi. <a href="{{ route('admin.settings.edit') }}">Sozlamalar →</a></div>
  @endunless
</div>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Model</th>
          <th>Diler</th>
          <th style="text-align:right">Xaridor narxi</th>
          <th style="text-align:right">Minimal narx</th>
          <th style="text-align:right">Farq</th>
          <th>Yangilangan</th>
        </tr>
      </thead>
      <tbody>
      @forelse($violations as $v)
        <tr>
          <td><a href="{{ route('admin.products.edit', $v['item']->product) }}" style="font-family:'JetBrains Mono',monospace;font-weight:600">{{ $v['item']->product->model_number }}</a>@if($v['unit'])<div class="form-hint">{{ $v['unit'] }}</div>@endif</td>
          <td>
            <a href="{{ route('admin.companies.show', $v['item']->company) }}">{{ $v['item']->company->displayName() }}</a>
            <div class="form-hint">{{ implode(' · ', array_filter([$v['item']->company->vat_status === 'payer' ? 'QQS bilan' : null, $v['item']->is_available ? null : 'mavjud emas'])) }}</div>
          </td>
          <td style="text-align:right;font-family:'JetBrains Mono',monospace">{{ $fmt($v['price']) }}</td>
          <td style="text-align:right;font-family:'JetBrains Mono',monospace">{{ $fmt($v['floor']) }}</td>
          <td style="text-align:right;font-family:'JetBrains Mono',monospace;color:var(--red)">−{{ $v['gap'] }}%</td>
          <td class="form-hint">{{ $v['item']->updated_at?->format('d.m.Y') }}</td>
        </tr>
      @empty
        <tr><td colspan="6" style="text-align:center;padding:32px;color:var(--muted)">Buzilishlar yo'q.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
