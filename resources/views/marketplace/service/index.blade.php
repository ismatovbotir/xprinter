@extends('layouts.marketplace')
@section('title', __('cabinet.service'))
@section('breadcrumb', __('cabinet.service'))

@section('content')
@php
  $badge = ['new' => 'badge-new', 'received' => 'badge-new', 'diagnosing' => 'badge-pending', 'waiting_parts' => 'badge-pending',
            'repaired' => 'badge-approved', 'returned' => 'badge-muted', 'rejected' => 'badge-rejected'];
@endphp

<div class="page-header">
  <div>
    <div class="page-title">{{ __('cabinet.service_title') }}</div>
    <div class="page-subtitle">{{ __('cabinet.service_sub') }}</div>
  </div>
</div>

@foreach(['success', 'error'] as $flash)
  @if(session($flash))<div class="alert alert-{{ $flash === 'error' ? 'danger' : 'success' }}" style="margin-bottom:16px">{{ session($flash) }}</div>@endif
@endforeach

@if($open->isNotEmpty())
<div class="card" style="margin-bottom:20px;border-color:var(--blue)">
  <div class="card-header"><div class="card-title">🛠 {{ __('cabinet.open_region', ['count' => $open->count()]) }}</div></div>
  <div style="padding:4px 20px 8px;font-size:13px;color:var(--muted)">{{ __('cabinet.service_first') }}</div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>{{ __('cabinet.code') }}</th><th>{{ __('cabinet.when') }}</th><th>{{ __('cabinet.model') }}</th><th>{{ __('cabinet.region') }}</th><th>{{ __('cabinet.problem') }}</th><th></th></tr></thead>
      <tbody>
      @foreach($open as $item)
        <tr>
          <td style="font-family:'JetBrains Mono',monospace;font-weight:600">{{ $item->code }}</td>
          <td class="form-hint">{{ $item->created_at->locale(app()->getLocale() === 'uz' ? 'uz_Latn' : app()->getLocale())->diffForHumans() }}</td>
          <td style="font-family:'JetBrains Mono',monospace">{{ $item->modelLabel() }}</td>
          <td>{{ ($item->region?->translations->firstWhere('lang', app()->getLocale()) ?? $item->region?->translations->first())?->name }}</td>
          <td style="max-width:320px">{{ \Illuminate\Support\Str::limit($item->problem, 90) }}</td>
          <td style="text-align:right">
            <form method="POST" action="{{ route('marketplace.service.accept', $item) }}">@csrf
              <button class="btn btn-primary" type="submit">{{ __('cabinet.accept') }}</button>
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
  <a href="{{ route('marketplace.service.index') }}" class="btn {{ !$status && !request('all') ? 'btn-primary' : 'btn-ghost' }}">{{ __('cabinet.in_work') }}</a>
  @foreach(\App\Models\ServiceRequest::STATUSES as $key => $label)
    @continue($key === 'new')
    <a href="{{ route('marketplace.service.index', ['status' => $key]) }}" class="btn {{ $status === $key ? 'btn-primary' : 'btn-ghost' }}">{{ __("cabinet.service_status.{$key}") }} ({{ $counts[$key] ?? 0 }})</a>
  @endforeach
  <a href="{{ route('marketplace.service.index', ['all' => 1]) }}" class="btn {{ request('all') ? 'btn-primary' : 'btn-ghost' }}">{{ __('cabinet.all') }}</a>
</div>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr><th>{{ __('cabinet.code') }}</th><th>{{ __('cabinet.customer') }}</th><th>Model / S/N</th><th>{{ __('cabinet.status') }}</th><th>{{ __('cabinet.warranty') }}</th><th>{{ __('cabinet.responsible') }}</th></tr></thead>
      <tbody>
      @forelse($items as $item)
        <tr style="cursor:pointer" onclick="location.href='{{ route('marketplace.service.show', $item) }}'">
          <td><a href="{{ route('marketplace.service.show', $item) }}" style="font-family:'JetBrains Mono',monospace;font-weight:600">{{ $item->code }}</a>
            <div class="form-hint">{{ $item->created_at->format('d.m.Y') }}</div></td>
          <td>{{ $item->name }}<div class="form-hint" style="font-family:'JetBrains Mono',monospace">{{ $item->phone }}</div></td>
          <td style="font-family:'JetBrains Mono',monospace">{{ $item->modelLabel() }}
            @if($item->serial)<div class="form-hint">{{ $item->serial }}{{ $item->serial_known ? ' ✓' : '' }}</div>@endif</td>
          <td><span class="badge {{ $badge[$item->status] ?? '' }}">{{ __("cabinet.service_status.{$item->status}") }}</span></td>
          <td class="form-hint">{{ __("cabinet.warranty_type.{$item->warranty}") }}</td>
          <td class="form-hint">{{ $item->assignedUser?->name ?? '—' }}</td>
        </tr>
      @empty
        <tr><td colspan="6" style="text-align:center;padding:48px;color:var(--muted)">{{ __('cabinet.no_service') }}</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
@if($items->hasPages())<div style="margin-top:16px">{{ $items->links() }}</div>@endif
@endsection
