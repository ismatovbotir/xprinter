@extends('layouts.admin')
@section('title', "So'rovlar")
@section('breadcrumb', "So'rovlar")

@section('content')
<div class="page-header">
  <div>
    <div class="page-title">Xaridor so'rovlari</div>
    <div class="page-subtitle">Dilerlarga yuborilgan barcha so'rovlar va sotuvchisi yo'q modellar bo'yicha sizga kelganlari</div>
  </div>
</div>

<div class="card" style="margin-bottom:16px">
  <div style="padding:16px 20px;display:flex;gap:32px;flex-wrap:wrap">
    @foreach(['total' => 'Jami', 'week' => '7 kun', 'platform' => 'Sizga: yangi', 'unclaimed' => 'Qabul qilinmagan (viloyat)', 'won' => 'Sotildi'] as $key => $label)
      <div><div class="form-hint">{{ $label }}</div><div style="font-family:'JetBrains Mono',monospace;font-size:20px;font-weight:700{{ in_array($key, ['unclaimed', 'platform'], true) && $stats[$key] ? ';color:var(--orange)' : '' }}">{{ $stats[$key] }}</div></div>
    @endforeach
  </div>
</div>

<div style="margin-bottom:12px;display:flex;gap:8px;flex-wrap:wrap">
  <a href="{{ route('admin.leads.index') }}" class="btn {{ !$filter ? 'btn-primary' : 'btn-ghost' }}">Hammasi</a>
  <a href="{{ route('admin.leads.index', ['filter' => 'unclaimed']) }}" class="btn {{ $filter === 'unclaimed' ? 'btn-primary' : 'btn-ghost' }}">Qabul qilinmagan</a>
  <a href="{{ route('admin.leads.index', ['filter' => 'platform']) }}" class="btn {{ $filter === 'platform' ? 'btn-primary' : 'btn-ghost' }}">Sizga kelgan</a>
  @foreach(\App\Models\Lead::STATUSES as $key => $label)
    <a href="{{ route('admin.leads.index', ['filter' => $key]) }}" class="btn {{ $filter === $key ? 'btn-primary' : 'btn-ghost' }}">{{ $label }}</a>
  @endforeach
</div>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Qachon</th><th>Mijoz</th><th>Model</th><th>Diler</th><th>Manba</th><th>Holat</th></tr></thead>
      <tbody>
      @forelse($leads as $lead)
        <tr>
          <td class="form-hint">{{ $lead->created_at->timezone('Asia/Tashkent')->format('d.m.Y H:i') }}</td>
          <td>{{ $lead->name }}<div class="form-hint" style="font-family:'JetBrains Mono',monospace">{{ $lead->phone }}</div></td>
          <td style="font-family:'JetBrains Mono',monospace">{{ $lead->product?->model_number ?? '—' }}</td>
          <td>
            @if($lead->isForPlatform())
              <a href="{{ route('admin.leads.show', $lead) }}" class="font-semibold text-blue">{{ $lead->status === 'new' ? 'Javob berish' : 'Ochish' }} →</a>
              <div class="form-hint">Sotuvchisi yo'q · {{ $lead->region?->translations->firstWhere('lang', 'uz')?->name }}</div>
            @elseif($lead->company)
              <a href="{{ route('admin.companies.show', $lead->company) }}">{{ $lead->company->displayName() }}</a>
            @else
              <span style="color:var(--orange)">Kutilmoqda · {{ $lead->region?->translations->firstWhere('lang', 'uz')?->name }}</span>
            @endif
          </td>
          <td class="form-hint">{{ \App\Models\Lead::SOURCES[$lead->source] ?? $lead->source }}</td>
          <td class="form-hint">{{ \App\Models\Lead::STATUSES[$lead->status] }}</td>
        </tr>
      @empty
        <tr><td colspan="6" style="text-align:center;padding:32px;color:var(--muted)">Hozircha so'rov yo'q.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
@if($leads->hasPages())<div style="margin-top:16px">{{ $leads->links() }}</div>@endif
@endsection
