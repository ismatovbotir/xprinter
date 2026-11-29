@extends('layouts.marketplace')
@section('title', 'Servis')
@section('breadcrumb', 'Servis')

@section('content')
@php
  $badge = ['new' => 'badge-new', 'received' => 'badge-new', 'diagnosing' => 'badge-pending', 'waiting_parts' => 'badge-pending',
            'repaired' => 'badge-approved', 'returned' => 'badge-muted', 'rejected' => 'badge-rejected'];
@endphp

<div class="page-header">
  <div>
    <div class="page-title">Servis so'rovlari</div>
    <div class="page-subtitle">Xaridorlar ta'mir va kafolat uchun yuborgan so'rovlar</div>
  </div>
</div>

@foreach(['success', 'error'] as $flash)
  @if(session($flash))<div class="alert alert-{{ $flash === 'error' ? 'danger' : 'success' }}" style="margin-bottom:16px">{{ session($flash) }}</div>@endif
@endforeach

@if($open->isNotEmpty())
<div class="card" style="margin-bottom:20px;border-color:var(--blue)">
  <div class="card-header"><div class="card-title">🛠 Viloyatingizdagi ochiq so'rovlar ({{ $open->count() }})</div></div>
  <div style="padding:4px 20px 8px;font-size:13px;color:var(--muted)">Birinchi qabul qilgan servis markazi mijoz kontaktini oladi.</div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Kod</th><th>Qachon</th><th>Model</th><th>Viloyat</th><th>Muammo</th><th></th></tr></thead>
      <tbody>
      @foreach($open as $item)
        <tr>
          <td style="font-family:'JetBrains Mono',monospace;font-weight:600">{{ $item->code }}</td>
          <td class="form-hint">{{ $item->created_at->diffForHumans() }}</td>
          <td style="font-family:'JetBrains Mono',monospace">{{ $item->modelLabel() }}</td>
          <td>{{ $item->region?->translations->firstWhere('lang', 'uz')?->name }}</td>
          <td style="max-width:320px">{{ \Illuminate\Support\Str::limit($item->problem, 90) }}</td>
          <td style="text-align:right">
            <form method="POST" action="{{ route('marketplace.service.accept', $item) }}">@csrf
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

<div style="margin-bottom:12px;display:flex;gap:8px;flex-wrap:wrap">
  <a href="{{ route('marketplace.service.index') }}" class="btn {{ !$status && !request('all') ? 'btn-primary' : 'btn-ghost' }}">Ishdagi</a>
  @foreach(\App\Models\ServiceRequest::STATUSES as $key => $label)
    @continue($key === 'new')
    <a href="{{ route('marketplace.service.index', ['status' => $key]) }}" class="btn {{ $status === $key ? 'btn-primary' : 'btn-ghost' }}">{{ $label }} ({{ $counts[$key] ?? 0 }})</a>
  @endforeach
  <a href="{{ route('marketplace.service.index', ['all' => 1]) }}" class="btn {{ request('all') ? 'btn-primary' : 'btn-ghost' }}">Hammasi</a>
</div>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Kod</th><th>Mijoz</th><th>Model / S/N</th><th>Holat</th><th>Kafolat</th><th>Mas'ul</th></tr></thead>
      <tbody>
      @forelse($items as $item)
        <tr style="cursor:pointer" onclick="location.href='{{ route('marketplace.service.show', $item) }}'">
          <td><a href="{{ route('marketplace.service.show', $item) }}" style="font-family:'JetBrains Mono',monospace;font-weight:600">{{ $item->code }}</a>
            <div class="form-hint">{{ $item->created_at->format('d.m.Y') }}</div></td>
          <td>{{ $item->name }}<div class="form-hint" style="font-family:'JetBrains Mono',monospace">{{ $item->phone }}</div></td>
          <td style="font-family:'JetBrains Mono',monospace">{{ $item->modelLabel() }}
            @if($item->serial)<div class="form-hint">{{ $item->serial }}{{ $item->serial_known ? ' ✓' : '' }}</div>@endif</td>
          <td><span class="badge {{ $badge[$item->status] ?? '' }}">{{ \App\Models\ServiceRequest::STATUSES[$item->status] }}</span></td>
          <td class="form-hint">{{ \App\Models\ServiceRequest::WARRANTY[$item->warranty] }}</td>
          <td class="form-hint">{{ $item->assignedUser?->name ?? '—' }}</td>
        </tr>
      @empty
        <tr><td colspan="6" style="text-align:center;padding:48px;color:var(--muted)">Hozircha servis so'rovi yo'q.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
@if($items->hasPages())<div style="margin-top:16px">{{ $items->links() }}</div>@endif
@endsection
