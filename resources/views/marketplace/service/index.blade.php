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
    <h1 class="page-title">{{ __('cabinet.service_title') }}</h1>
    <div class="page-subtitle">{{ __('cabinet.service_sub') }}</div>
  </div>
</div>

@if($open->isNotEmpty())
<div class="card" style="margin-bottom:20px;border-color:var(--blue)">
  <div class="card-header"><div class="card-title">🛠 {{ __('cabinet.open_region', ['count' => $open->count()]) }}</div></div>
  <div style="padding:4px 20px 8px;font-size:13px;color:var(--muted)">{{ __('cabinet.service_first') }}</div>
  <div class="table-wrap">
    <table class="max-md:min-w-0">
      <thead><tr><th class="max-md:hidden">{{ __('cabinet.code') }}</th><th class="max-md:hidden">{{ __('cabinet.when') }}</th><th class="max-md:hidden">{{ __('cabinet.model') }}</th><th class="max-md:hidden">{{ __('cabinet.region') }}</th><th class="max-md:px-4">{{ __('cabinet.problem') }}</th><th></th></tr></thead>
      <tbody>
      @foreach($open as $item)
        <tr>
          @php($regionName = ($item->region?->translations->firstWhere('lang', app()->getLocale()) ?? $item->region?->translations->first())?->name)
          <td class="font-mono font-semibold max-md:hidden">{{ $item->code }}</td>
          <td class="form-hint max-md:hidden">{{ $item->created_at->locale(app()->getLocale() === 'uz' ? 'uz_Latn' : app()->getLocale())->diffForHumans() }}</td>
          <td class="font-mono max-md:hidden">{{ $item->modelLabel() }}</td>
          <td class="max-md:hidden">{{ ($item->region?->translations->firstWhere('lang', app()->getLocale()) ?? $item->region?->translations->first())?->name }}</td>
          <td class="max-w-80 max-md:px-4"><div class="font-mono text-[13px] font-semibold text-ink md:hidden">{{ $item->modelLabel() }}</div><div class="form-hint md:hidden">{{ $item->code }}, {{ $regionName }}</div><div class="font-semibold">{{ __("services.kinds.{$item->kind}") }}</div>{{ \Illuminate\Support\Str::limit($item->problem, 90) }}</td>
          <td class="text-right max-md:px-4">
            <form method="POST" action="{{ route('marketplace.service.accept', $item) }}">@csrf
              <button class="btn btn-primary whitespace-nowrap" type="submit">{{ __('cabinet.accept') }}</button>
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
    <table class="max-md:min-w-0">
      <thead><tr><th class="max-md:px-4">{{ __('cabinet.code') }}</th><th class="max-md:hidden">{{ __('cabinet.customer') }}</th><th class="max-md:hidden">{{ __('cabinet.model') }} / S/N</th><th class="max-md:px-4">{{ __('cabinet.status') }}</th><th class="max-md:hidden">{{ __('cabinet.warranty') }}</th><th class="max-md:hidden">{{ __('cabinet.responsible') }}</th></tr></thead>
      <tbody>
      @forelse($items as $item)
        <tr style="cursor:pointer" onclick="location.href='{{ route('marketplace.service.show', $item) }}'">
          <td class="max-md:px-4"><a href="{{ route('marketplace.service.show', $item) }}" style="font-family:'JetBrains Mono',monospace;font-weight:600">{{ $item->code }}</a>
            <div class="form-hint">{{ $item->created_at->timezone('Asia/Tashkent')->format('d.m.Y') }}</div>
            <div class="mt-1 text-ink md:hidden">{{ $item->name }}</div>
            <div class="form-hint font-mono md:hidden">{{ $item->phone }}<br>{{ $item->modelLabel() }}</div></td>
          <td class="max-md:hidden">{{ $item->name }}<div class="form-hint" style="font-family:'JetBrains Mono',monospace">{{ $item->phone }}</div></td>
          <td class="font-mono max-md:hidden">{{ $item->modelLabel() }}
            <div class="form-hint">{{ __("services.kinds.{$item->kind}") }}</div>
            @if($item->serial)<div class="form-hint">{{ $item->serial }}{{ $item->serial_known ? ' ✓' : '' }}</div>@endif</td>
          <td class="max-md:px-4"><span class="badge {{ $badge[$item->status] ?? '' }}">{{ __("cabinet.service_status.{$item->status}") }}</span></td>
          <td class="form-hint max-md:hidden">{{ __("cabinet.warranty_type.{$item->warranty}") }}</td>
          <td class="form-hint max-md:hidden">{{ $item->assignedUser?->name ?? '—' }}@if($item->address)<span class="block text-xs">{{ $item->address->label() }}</span>@endif</td>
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
