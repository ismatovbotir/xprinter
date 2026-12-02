{{-- Shared body for 403/404. Expects $code. --}}
@extends('layouts.app')
@section('title', __("errors.title_{$code}"))
@section('robots', 'noindex')

@section('content')
<section class="section">
  <div class="container">
    <div class="pub-empty" style="max-width:560px;margin:40px auto">
      <div style="font-family:'JetBrains Mono',monospace;font-size:13px;letter-spacing:0.15em;color:var(--blue)">{{ $code }}</div>
      <h1 style="font-size:clamp(24px,3vw,34px);letter-spacing:-0.02em;color:var(--ink);margin:10px 0 12px">{{ __("errors.title_{$code}") }}</h1>
      <p>{{ __("errors.text_{$code}") }}</p>
      <div style="display:flex;flex-wrap:wrap;gap:10px;justify-content:center;margin-top:20px">
        <a href="{{ route('home') }}" class="pub-btn pub-btn-primary pub-btn-sm">{{ __('errors.home') }}</a>
        <a href="{{ route('catalog') }}" class="pub-btn pub-btn-ghost pub-btn-sm">{{ __('nav.catalog') }}</a>
        <a href="{{ route('support.index') }}" class="pub-btn pub-btn-ghost pub-btn-sm">{{ __('nav.support') }}</a>
      </div>
    </div>
  </div>
</section>
@endsection
