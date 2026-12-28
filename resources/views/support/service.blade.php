@extends('layouts.app')
@section('title', __('services.title'))
@section('description', __('services.meta'))
@section('og_title', __('services.title') . ' — Xprinter.uz')
@section('og_description', __('services.meta'))

@section('content')
<div class="pub-page-header">
  <div class="container">
    <nav class="prod-breadcrumb" aria-label="{{ __('product.breadcrumb') }}">
      <a href="{{ route('home') }}">{{ __('product.home') }}</a> /
      <a href="{{ route('support.index') }}">{{ __('support.title') }}</a> /
      <span aria-current="page">{{ __('services.title') }}</span>
    </nav>
    <h1>{{ __('services.title') }}</h1>
    <p>{{ __('services.sub') }}</p>
  </div>
</div>

<section class="section">
  <div class="container service-layout">
    <livewire:service-request-form :model="$model" :kind="$kind" />

    <aside class="service-aside">
      <h2 class="prod-section-title">{{ __('service.before_title') }}</h2>
      <ul class="service-steps">
        <li>{{ __('service.before_1') }} <a href="{{ route('support.type', 'troubleshooting') }}">{{ __('service.before_1_link') }} →</a></li>
        <li>{{ __('service.before_2') }}</li>
        <li>{{ __('service.before_3') }}</li>
      </ul>
      <h2 class="prod-section-title">{{ __('service.how_title') }}</h2>
      <p class="partner-muted">{{ __('service.how_text') }}</p>
      <p><a href="{{ route('partners.index', ['type' => 'service']) }}" class="pub-btn pub-btn-ghost">{{ __('support.find_service') }}</a></p>
    </aside>
  </div>
</section>
@endsection
