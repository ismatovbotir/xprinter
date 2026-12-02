@extends('layouts.marketplace')
@section('title', "So'rovlar")
@section('breadcrumb', "So'rovlar")

@section('content')
@php
  $badge = ['new' => 'badge-new', 'in_progress' => 'badge-pending', 'won' => 'badge-approved', 'lost' => 'badge-muted', 'spam' => 'badge-muted'];
@endphp

<div class="page-header">
  <div>
    <div class="page-title">So'rovlar</div>
    <div class="page-subtitle">Xaridorlar saytdan yuborgan so'rovlar. Tez qo'ng'iroq qilgan diler mijozni yutadi.</div>
  </div>
</div>

@foreach(['success', 'error'] as $flash)
  @if(session($flash))<div class="alert alert-{{ $flash === 'error' ? 'danger' : 'success' }}" style="margin-bottom:16px">{{ session($flash) }}</div>@endif
@endforeach

@if($open->isNotEmpty())
<div class="card" style="margin-bottom:20px;border-color:var(--blue)">
  <div class="card-header"><div class="card-title">📍 Viloyatingizdagi ochiq so'rovlar ({{ $open->count() }})</div></div>
  <div style="padding:4px 20px 8px;font-size:13px;color:var(--muted)">Xaridor viloyatdagi istalgan dilerni so'radi. Birinchi qabul qilgan diler kontaktni oladi.</div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Qachon</th><th>Model</th><th>Viloyat</th><th>Xabar</th><th></th></tr></thead>
      <tbody>
      @foreach($open as $lead)
        <tr>
          <td class="form-hint">{{ $lead->created_at->diffForHumans() }}</td>
          <td style="font-family:'JetBrains Mono',monospace;font-weight:600">{{ $lead->product?->model_number ?? '—' }}</td>
          <td>{{ $lead->region?->translations->firstWhere('lang', 'uz')?->name }}</td>
          <td style="max-width:320px">{{ \Illuminate\Support\Str::limit($lead->message, 90) ?: '—' }}</td>
          <td style="text-align:right">
            <form method="POST" action="{{ route('marketplace.leads.accept', $lead) }}">@csrf
              <button class="btn btn-primary" type="submit">Qabul qilish</button>
            </form>
          </td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif

<div class="filter-bar" style="margin-bottom:12px;display:flex;gap:8px;flex-wrap:wrap">
  <a href="{{ route('marketplace.leads.index') }}" class="btn {{ !$status && !request('mine') ? 'btn-primary' : 'btn-ghost' }}">Hammasi ({{ $counts->sum() }})</a>
  @foreach(\App\Models\Lead::STATUSES as $key => $label)
    <a href="{{ route('marketplace.leads.index', ['status' => $key]) }}" class="btn {{ $status === $key ? 'btn-primary' : 'btn-ghost' }}">{{ $label }} ({{ $counts[$key] ?? 0 }})</a>
  @endforeach
  <a href="{{ route('marketplace.leads.index', ['mine' => 1]) }}" class="btn {{ request('mine') ? 'btn-primary' : 'btn-ghost' }}">Menga biriktirilgan</a>
</div>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Qachon</th><th>Mijoz</th><th>Model</th><th>Manba</th><th>Holat</th><th>Mas'ul</th></tr></thead>
      <tbody>
      @forelse($leads as $lead)
        <tr style="cursor:pointer" onclick="location.href='{{ route('marketplace.leads.show', $lead) }}'">
          <td class="form-hint">{{ $lead->created_at->format('d.m.Y H:i') }}</td>
          <td>
            <a href="{{ route('marketplace.leads.show', $lead) }}" style="font-weight:600">{{ $lead->name }}</a>
            <div class="form-hint" style="font-family:'JetBrains Mono',monospace">{{ $lead->phone }}</div>
          </td>
          <td style="font-family:'JetBrains Mono',monospace">{{ $lead->product?->model_number ?? '—' }}</td>
          <td class="form-hint">{{ \App\Models\Lead::SOURCES[$lead->source] ?? $lead->source }}{{ $lead->type === 'region' ? ' · viloyat' : '' }}</td>
          <td><span class="badge {{ $badge[$lead->status] ?? '' }}">{{ \App\Models\Lead::STATUSES[$lead->status] }}</span></td>
          <td class="form-hint">{{ $lead->assignedUser?->name ?? '—' }}</td>
        </tr>
      @empty
        <tr><td colspan="6" style="padding:48px 16px;color:var(--muted)">
          {{-- Sticky so the message stays in view when the table scrolls sideways on phones. --}}
          <div style="position:sticky;left:16px;width:min(560px, calc(100vw - 80px));margin:0;text-align:center;white-space:normal">
            Hozircha so'rov yo'q. Narxlaringiz va mavjudlik to'g'ri bo'lsa, xaridorlar mahsulot sahifasidan yozishadi.
            <div style="margin-top:12px"><a href="{{ route('marketplace.assortiment.index') }}" class="btn btn-ghost">Assortimentni tekshirish</a></div>
          </div>
        </td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
@if($leads->hasPages())<div style="margin-top:16px">{{ $leads->links() }}</div>@endif
@endsection
