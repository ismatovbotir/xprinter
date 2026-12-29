{{-- Shared body of the error pages. Expects $code. --}}
@extends('layouts.app')
@php($texts = in_array($code, [403, 404], true) ? 'errors' : 'error_pages')
@section('title', __("{$texts}.title_{$code}"))
@section('robots', 'noindex')

@section('content')
<section class="section">
  <div class="container">
    <div class="pub-empty" style="max-width:560px;margin:40px auto">
      <div style="font-family:'JetBrains Mono',monospace;font-size:13px;letter-spacing:0.15em;color:var(--blue)">{{ $code }}</div>
      <h1 style="font-size:clamp(24px,3vw,34px);letter-spacing:-0.02em;color:var(--ink);margin:10px 0 12px">{{ __("{$texts}.title_{$code}") }}</h1>
      <p>{{ __("{$texts}.text_{$code}") }}</p>
      <div style="display:flex;flex-wrap:wrap;gap:10px;justify-content:center;margin-top:20px">
        <a href="{{ route('home') }}" class="pub-btn pub-btn-primary pub-btn-sm">{{ __('errors.home') }}</a>
        <a href="{{ route('catalog') }}" class="pub-btn pub-btn-ghost pub-btn-sm">{{ __('nav.catalog') }}</a>
        <a href="{{ route('support.index') }}" class="pub-btn pub-btn-ghost pub-btn-sm">{{ __('nav.support') }}</a>
      </div>
    </div>
  </div>
</section>
@endsection
