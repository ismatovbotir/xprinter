@extends('layouts.admin')
@section('title', 'Minimal narxdan past takliflar')
@section('breadcrumb', 'Minimal narx')

@section('content')
@php $fmt = fn ($v) => \App\Services\Pricing::format($v); @endphp

<div class="page-header">
  <div>
    <h1 class="page-title">Minimal narxdan past takliflar</h1>
    <div class="page-subtitle">Xaridor ko'radigan chakana narxi siz belgilagan minimal narxdan past bo'lgan takliflar. Dilerlar istalgan narxni qo'yadi va minimal narxni ko'rmaydi, bu hisobot faqat sizga ko'rinadi.</div>
  </div>
</div>

<div class="card mb-4">
  <div class="flex flex-wrap gap-8 px-5 py-4">
    <div><div class="form-hint">Minimal narx belgilangan modellar</div><div class="font-mono text-xl font-bold">{{ $floorsSet }}</div></div>
    <div><div class="form-hint">Past narxli takliflar</div><div @class(['font-mono text-xl font-bold', 'text-orange' => $offers->isNotEmpty()])>{{ $offers->count() }}</div></div>
    <div><div class="form-hint">Dilerlar</div><div class="font-mono text-xl font-bold">{{ $offers->pluck('item.company_id')->unique()->count() }}</div></div>
    <div><div class="form-hint">Shundan QQS bilan</div><div class="font-mono text-xl font-bold">{{ $offers->where('item.company.vat_status', 'payer')->count() }}</div></div>
    <div><div class="form-hint">USD kursi</div><div class="font-mono text-xl font-bold">{{ $usdRate ? $fmt($usdRate) . " so'm" : '—' }}</div></div>
  </div>
  @unless($usdRate)
  <div class="px-5 pb-4 text-[13px] text-muted">USD kursi kiritilmagan: o'z kursi yo'q dilerlarning dollardagi narxlari hisobotga kirmaydi. <a href="{{ route('admin.settings.edit') }}">Sozlamalar →</a></div>
  @endunless
</div>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Model</th>
          <th>Diler</th>
          <th class="text-right">Xaridor narxi</th>
          <th class="text-right">Minimal narx</th>
          <th class="text-right">Farq</th>
          <th>Yangilangan</th>
        </tr>
      </thead>
      <tbody>
      @forelse($offers as $row)
        <tr>
          <td><a href="{{ route('admin.products.edit', $row['item']->product) }}" class="font-mono font-semibold">{{ $row['item']->product->model_number }}</a>@if($version = $row['item']->version())<div class="form-hint">{{ $version }}</div>@endif @if($row['unit'])<div class="form-hint">{{ $row['unit'] }}</div>@endif</td>
          <td>
            <a href="{{ route('admin.companies.show', $row['item']->company) }}">{{ $row['item']->company->displayName() }}</a>
            <div class="form-hint">{{ implode(' · ', array_filter([$row['item']->company->vat_status === 'payer' ? 'QQS bilan' : null, $row['item']->is_available ? null : 'mavjud emas'])) }}</div>
          </td>
          <td class="text-right font-mono">{{ $fmt($row['price']) }}</td>
          <td class="text-right font-mono">{{ $fmt($row['floor']) }}</td>
          <td class="text-right font-mono font-semibold text-orange">−{{ $row['gap'] }}%</td>
          <td class="form-hint">{{ $row['item']->updated_at?->format('d.m.Y') }}</td>
        </tr>
      @empty
        <tr><td colspan="6" class="p-8 text-center text-muted">Hozircha bunday takliflar yo'q.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
