@extends('layouts.marketplace')
@section('title', __('cabinet.leads'))
@section('breadcrumb', __('cabinet.leads'))

@section('content')
@php
  $badge = ['new' => 'badge-new', 'in_progress' => 'badge-pending', 'won' => 'badge-approved', 'lost' => 'badge-muted', 'spam' => 'badge-muted'];
@endphp

<div class="page-header">
  <div>
    <h1 class="page-title">{{ __('cabinet.leads') }}</h1>
    <div class="page-subtitle">{{ __('cabinet.leads_sub') }}</div>
  </div>
</div>

@if($open->isNotEmpty())
<div class="card" style="margin-bottom:20px;border-color:var(--blue)">
  <div class="card-header"><div class="card-title">📍 {{ __('cabinet.open_region', ['count' => $open->count()]) }}</div></div>
  <div style="padding:4px 20px 8px;font-size:13px;color:var(--muted)">{{ __('cabinet.open_leads_text') }}</div>
  <div class="table-wrap">
    <table class="max-md:min-w-0">
      <thead><tr><th class="max-md:hidden">{{ __('cabinet.when') }}</th><th class="max-md:px-4">{{ __('cabinet.model') }}</th><th class="max-md:hidden">{{ __('cabinet.region') }}</th><th class="max-md:hidden">{{ __('cabinet.message') }}</th><th></th></tr></thead>
      <tbody>
      @foreach($open as $lead)
        <tr>
          <td class="form-hint max-md:hidden">{{ $lead->created_at->locale(app()->getLocale() === 'uz' ? 'uz_Latn' : app()->getLocale())->diffForHumans() }}</td>
          @php($regionName = ($lead->region?->translations->firstWhere('lang', app()->getLocale()) ?? $lead->region?->translations->first())?->name)
          <td class="max-md:px-4"><span class="font-mono font-semibold">{{ $lead->model() ?? '—' }}</span>
            <div class="form-hint md:hidden">{{ $regionName }}, {{ $lead->created_at->timezone('Asia/Tashkent')->format('d.m.Y') }}</div>
            @if($lead->message)<div class="mt-1 text-[13px] md:hidden">{{ \Illuminate\Support\Str::limit($lead->message, 90) }}</div>@endif</td>
          <td class="max-md:hidden">{{ ($lead->region?->translations->firstWhere('lang', app()->getLocale()) ?? $lead->region?->translations->first())?->name }}</td>
          <td class="max-w-80 max-md:hidden">{{ \Illuminate\Support\Str::limit($lead->message, 90) ?: '—' }}</td>
          <td class="text-right max-md:px-4">
            <form method="POST" action="{{ route('marketplace.leads.accept', $lead) }}">@csrf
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

<div class="filter-bar" style="margin-bottom:12px;display:flex;gap:8px;flex-wrap:wrap">
  <a href="{{ route('marketplace.leads.index') }}" class="btn {{ !$status && !request('mine') ? 'btn-primary' : 'btn-ghost' }}">{{ __('cabinet.all') }} ({{ $counts->sum() }})</a>
  @foreach(\App\Models\Lead::STATUSES as $key => $label)
    <a href="{{ route('marketplace.leads.index', ['status' => $key]) }}" class="btn {{ $status === $key ? 'btn-primary' : 'btn-ghost' }}">{{ __("cabinet.lead_status.{$key}") }} ({{ $counts[$key] ?? 0 }})</a>
  @endforeach
  <a href="{{ route('marketplace.leads.index', ['mine' => 1]) }}" class="btn {{ request('mine') ? 'btn-primary' : 'btn-ghost' }}">{{ __('cabinet.assigned_to_me') }}</a>
</div>

<div class="card">
  <div class="table-wrap">
    <table class="max-md:min-w-0">
      <thead><tr><th class="max-md:hidden">{{ __('cabinet.when') }}</th><th class="max-md:px-4">{{ __('cabinet.customer') }}</th><th class="max-md:hidden">{{ __('cabinet.model') }}</th><th class="max-md:hidden">{{ __('cabinet.source') }}</th><th class="max-md:px-4">{{ __('cabinet.status') }}</th><th class="max-md:hidden">{{ __('cabinet.responsible') }}</th></tr></thead>
      <tbody>
      @forelse($leads as $lead)
        <tr style="cursor:pointer" onclick="location.href='{{ route('marketplace.leads.show', $lead) }}'">
          <td class="form-hint max-md:hidden">{{ $lead->created_at->timezone('Asia/Tashkent')->format('d.m.Y H:i') }}</td>
          <td class="max-md:px-4">
            <a href="{{ route('marketplace.leads.show', $lead) }}" style="font-weight:600">{{ $lead->name }}</a>
            <div class="form-hint" style="font-family:'JetBrains Mono',monospace">{{ $lead->phone }}</div>
            <div class="form-hint md:hidden">{{ $lead->model() ? $lead->model().', ' : '' }}{{ $lead->created_at->timezone('Asia/Tashkent')->format('d.m.Y H:i') }}</div>
          </td>
          <td class="font-mono max-md:hidden">{{ $lead->model() ?? '—' }}</td>
          <td class="form-hint max-md:hidden">{{ Lang::has("cabinet.lead_source.{$lead->source}") ? __("cabinet.lead_source.{$lead->source}") : $lead->source }}{{ $lead->type === 'region' ? ' · '.__('cabinet.by_region') : '' }}</td>
          <td class="max-md:px-4"><span class="badge {{ $badge[$lead->status] ?? '' }}">{{ __("cabinet.lead_status.{$lead->status}") }}</span></td>
          <td class="form-hint max-md:hidden">{{ $lead->assignedUser?->name ?? '—' }}@if($lead->address)<span class="block text-xs">{{ $lead->address->label() }}</span>@endif</td>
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
