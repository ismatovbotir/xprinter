@extends('layouts.marketplace')
@section('title', __('cabinet.terms'))
@section('breadcrumb', __('cabinet.terms'))

@section('content')
@php $t = $term->t(); @endphp

<div class="page-header">
  <div>
    <div class="page-title">{{ $t?->title ?? __('cabinet.terms') }}</div>
    <div class="page-subtitle">{{ __('cabinet.version_no', ['v' => $term->version]) }} · {{ $term->published_at?->format('d.m.Y') }}</div>
  </div>
</div>

@if($needsAcceptance)
<div class="alert alert-warning" style="margin-bottom:16px">
  @if(auth()->user()->isOwner())
    <strong>{{ __('cabinet.new_terms') }}</strong> {{ __('cabinet.new_terms_owner') }}
  @else
    <strong>{{ __('cabinet.new_terms') }}</strong> {{ __('cabinet.new_terms_staff') }}
  @endif
  @if($term->changes)<div style="margin-top:6px">{{ __('cabinet.terms_changes', ['text' => $term->changes]) }}</div>@endif
</div>
@endif

<div class="card" style="margin-bottom:16px;">
  <div class="terms-body [&_ol]:list-decimal" style="padding:24px 28px;font-size:14px;line-height:1.7;color:var(--ink-soft)">
    {!! \App\Support\SafeHtml::clean($t?->body) !!}
  </div>
</div>

@if($needsAcceptance && auth()->user()->isOwner())
<form method="POST" action="{{ route('marketplace.terms.accept') }}" class="card" style="margin-bottom:16px">
  @csrf
  <input type="hidden" name="version" value="{{ $term->version }}">
  <div style="padding:18px 22px;display:flex;flex-direction:column;gap:14px">
    <label style="display:flex;gap:10px;align-items:flex-start;cursor:pointer;font-size:13.5px">
      <input type="checkbox" name="agree" value="1" style="width:16px;height:16px;accent-color:var(--blue);margin-top:2px">
      <span>{{ __('cabinet.terms_agree', ['company' => auth()->user()->company->displayName(), 'v' => $term->version]) }}</span>
    </label>
    @error('agree')<div class="invalid-feedback" style="display:block">{{ $message }}</div>@enderror
    @error('version')<div class="invalid-feedback" style="display:block">{{ $message }}</div>@enderror
    <div><button type="submit" class="btn btn-primary">{{ __('cabinet.i_accept') }}</button></div>
  </div>
</form>
@endif

@if($accepted->isNotEmpty())
<div class="card">
  <div class="card-header"><div class="card-title">{{ __('cabinet.accepted_versions') }}</div></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>{{ __('cabinet.version') }}</th><th>{{ __('cabinet.date') }}</th><th>{{ __('cabinet.who') }}</th></tr></thead>
      <tbody>
      @foreach($accepted as $a)
        <tr>
          <td style="font-family:'JetBrains Mono',monospace">v{{ $a->term->version }}</td>
          <td>{{ $a->accepted_at->format('d.m.Y H:i') }}</td>
          <td>{{ $a->user?->name ?? '—' }}</td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif

<p style="margin-top:16px;font-size:12px;color:var(--muted)">{{ __('cabinet.terms_public') }} <a href="{{ route('partners.terms') }}" target="_blank" rel="noopener">{{ route('partners.terms') }}</a></p>
@endsection
