@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
<div class="page-header">
  <div>
    <div class="page-title">Dashboard</div>
    <div class="page-subtitle">Xush kelibsiz, {{ auth()->user()->name }}. {{ now(\App\Services\PageViews::TIMEZONE)->format('d.m.Y') }}</div>
  </div>
  <a href="{{ route('admin.statistics.index') }}" class="btn btn-ghost">Statistika</a>
</div>

<div class="mb-5 grid items-start gap-4 lg:grid-cols-[3fr_2fr]">
  <section class="card">
    <div class="card-header"><h2 class="card-title m-0">Sizni kutmoqda</h2></div>
    @forelse($tasks as [$label, $count, $url])
    <a href="{{ $url }}" class="flex items-center gap-4 border-b border-line px-5 py-3.5 text-ink no-underline last:border-0 hover:bg-bg-soft">
      <span class="min-w-9 rounded-full bg-blue-soft px-2.5 py-1 text-center text-sm font-bold tabular-nums text-blue-deep">{{ $count }}</span>
      <span class="flex-1 text-sm font-medium">{{ $label }}</span>
      <span class="text-muted" aria-hidden="true">→</span>
    </a>
    @empty
    <p class="m-0 px-5 py-8 text-center text-sm text-muted">Hammasi bajarilgan, kutayotgan ish yo'q.</p>
    @endforelse
  </section>

  <div class="grid grid-cols-2 gap-3">
    @foreach($tiles as [$label, $value, $url])
    <a href="{{ $url }}" class="card p-4 no-underline hover:border-line-hi">
      <div class="text-[13px] text-muted">{{ $label }}</div>
      <div class="mt-1 text-2xl font-bold tabular-nums text-ink">{{ $value }}</div>
    </a>
    @endforeach
  </div>
</div>

@if($setup)
<section class="mb-5 rounded-xl border border-line bg-bg-blue px-5 py-4 text-[13px] text-ink-soft">
  <h2 class="m-0 mb-2 text-sm font-bold text-ink">Sozlash kerak</h2>
  <ul class="m-0 flex flex-col gap-1 pl-4">@foreach($setup as $item)<li>{{ $item }}</li>@endforeach</ul>
</section>
@endif

<section class="card">
  <div class="card-header">
    <h2 class="card-title m-0">Oxirgi tasdiqlangan kompaniyalar</h2>
    <a href="{{ route('admin.companies.index') }}" class="text-[13px]">Barchasi</a>
  </div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Kompaniya</th><th>INN</th><th>Turi</th><th>Shahar</th></tr></thead>
      <tbody>
        @forelse($companies as $company)
        <tr>
          <td><a href="{{ route('admin.companies.show', $company) }}" class="font-semibold text-ink">{{ $company->displayName() }}</a></td>
          <td class="font-mono text-[13px]">{{ $company->inn ?? '—' }}</td>
          <td>{{ collect($company->types)->map(fn ($t) => ['retail' => 'Chakana', 'partner' => 'Hamkorlik', 'service' => 'Servis'][$t] ?? $t)->implode(', ') ?: '—' }}</td>
          <td>{{ implode(', ', $company->cityLabels()) ?: '—' }}</td>
        </tr>
        @empty
        <tr><td colspan="4" class="py-8! text-center text-muted">Hali kompaniyalar yo'q</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</section>
@endsection
