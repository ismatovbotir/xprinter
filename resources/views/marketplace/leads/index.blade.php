@extends('layouts.marketplace')
@section('title', __('cabinet.leads'))
@section('breadcrumb', __('cabinet.leads'))

@section('content')
@php
  $badge = ['new' => 'badge-new', 'in_progress' => 'badge-pending', 'won' => 'badge-approved', 'lost' => 'badge-muted', 'spam' => 'badge-muted'];
@endphp

<div class="page-header">
  <div>
    <div class="page-title">{{ __('cabinet.leads') }}</div>
    <div class="page-subtitle">{{ __('cabinet.leads_sub') }}</div>
  </div>
</div>

@foreach(['success', 'error'] as $flash)
  @if(session($flash))<div class="alert alert-{{ $flash === 'error' ? 'danger' : 'success' }}" style="margin-bottom:16px">{{ session($flash) }}</div>@endif
@endforeach

@if($open->isNotEmpty())
<div class="card" style="margin-bottom:20px;border-color:var(--blue)">
  <div class="card-header"><div class="card-title">📍 {{ __('cabinet.open_region', ['count' => $open->count()]) }}</div></div>
  <div style="padding:4px 20px 8px;font-size:13px;color:var(--muted)">{{ __('cabinet.open_leads_text') }}</div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>{{ __('cabinet.when') }}</th><th>{{ __('cabinet.model') }}</th><th>{{ __('cabinet.region') }}</th><th>{{ __('cabinet.message') }}</th><th></th></tr></thead>
      <tbody>
      @foreach($open as $lead)
        <tr>
          <td class="form-hint">{{ $lead->created_at->locale(app()->getLocale() === 'uz' ? 'uz_Latn' : app()->getLocale())->diffForHumans() }}</td>
          <td style="font-family:'JetBrains Mono',monospace;font-weight:600">{{ $lead->product?->model_number ?? '—' }}</td>
          <td>{{ ($lead->region?->translations->firstWhere('lang', app()->getLocale()) ?? $lead->region?->translations->first())?->name }}</td>
          <td style="max-width:320px">{{ \Illuminate\Support\Str::limit($lead->message, 90) ?: '—' }}</td>
          <td style="text-align:right">
            <form method="POST" action="{{ route('marketplace.leads.accept', $lead) }}">@csrf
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

<div class="filter-bar" style="margin-bottom:12px;display:flex;gap:8px;flex-wrap:wrap">
  <a href="{{ route('marketplace.leads.index') }}" class="btn {{ !$status && !request('mine') ? 'btn-primary' : 'btn-ghost' }}">{{ __('cabinet.all') }} ({{ $counts->sum() }})</a>
  @foreach(\App\Models\Lead::STATUSES as $key => $label)
    <a href="{{ route('marketplace.leads.index', ['status' => $key]) }}" class="btn {{ $status === $key ? 'btn-primary' : 'btn-ghost' }}">{{ __("cabinet.lead_status.{$key}") }} ({{ $counts[$key] ?? 0 }})</a>
  @endforeach
  <a href="{{ route('marketplace.leads.index', ['mine' => 1]) }}" class="btn {{ request('mine') ? 'btn-primary' : 'btn-ghost' }}">{{ __('cabinet.assigned_to_me') }}</a>
</div>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr><th>{{ __('cabinet.when') }}</th><th>{{ __('cabinet.customer') }}</th><th>{{ __('cabinet.model') }}</th><th>{{ __('cabinet.source') }}</th><th>{{ __('cabinet.status') }}</th><th>{{ __('cabinet.responsible') }}</th></tr></thead>
      <tbody>
      @forelse($leads as $lead)
        <tr style="cursor:pointer" onclick="location.href='{{ route('marketplace.leads.show', $lead) }}'">
          <td class="form-hint">{{ $lead->created_at->format('d.m.Y H:i') }}</td>
          <td>
            <a href="{{ route('marketplace.leads.show', $lead) }}" style="font-weight:600">{{ $lead->name }}</a>
            <div class="form-hint" style="font-family:'JetBrains Mono',monospace">{{ $lead->phone }}</div>
          </td>
          <td style="font-family:'JetBrains Mono',monospace">{{ $lead->product?->model_number ?? '—' }}</td>
          <td class="form-hint">{{ Lang::has("cabinet.lead_source.{$lead->source}") ? __("cabinet.lead_source.{$lead->source}") : $lead->source }}{{ $lead->type === 'region' ? ' · '.__('cabinet.by_region') : '' }}</td>
          <td><span class="badge {{ $badge[$lead->status] ?? '' }}">{{ __("cabinet.lead_status.{$lead->status}") }}</span></td>
          <td class="form-hint">{{ $lead->assignedUser?->name ?? '—' }}</td>
        </tr>
      @empty
        <tr><td colspan="6" style="padding:48px 16px;color:var(--muted)">
          {{-- Sticky so the message stays in view when the table scrolls sideways on phones. --}}
          <div style="position:sticky;left:16px;width:min(560px, calc(100vw - 80px));margin:0;text-align:center;white-space:normal">
            {{ __('cabinet.no_leads') }}
            <div style="margin-top:12px"><a href="{{ route('marketplace.assortiment.index') }}" class="btn btn-ghost">{{ __('cabinet.check_assortment') }}</a></div>
          </div>
        </td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
@if($leads->hasPages())<div style="margin-top:16px">{{ $leads->links() }}</div>@endif
@endsection
