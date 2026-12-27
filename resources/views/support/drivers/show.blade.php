@extends('layouts.app')
@php
  $locale  = app()->getLocale();
  $trans   = $product->translations->firstWhere('lang', $locale) ?? $product->translations->firstWhere('lang', 'uz');
  $title   = __('drivers.model_title', ['model' => $product->model_number]);
  $meta    = __('drivers.model_meta', ['model' => $product->model_number]);
  $prodUrl = $product->category ? route('products.show', ['category' => $product->category->slug, 'slug' => $product->slug]) : null;
@endphp
@section('title', $title)
@section('description', $meta)
@section('og_title', $title)
@section('og_description', $meta)

@push('schema')
<script type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>[
    ['@type'=>'ListItem','position'=>1,'name'=>__('product.home'),'item'=>url('/')],
    ['@type'=>'ListItem','position'=>2,'name'=>__('support.title'),'item'=>route('support.index')],
    ['@type'=>'ListItem','position'=>3,'name'=>__('drivers.title'),'item'=>route('support.drivers.index')],
    ['@type'=>'ListItem','position'=>4,'name'=>$product->model_number,'item'=>route('support.drivers.show', $product->slug)],
]], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')
<div class="pub-page-header">
  <div class="container">
    <nav class="kb-breadcrumb" aria-label="{{ __('product.breadcrumb') }}">
      <a href="{{ route('home') }}">{{ __('product.home') }}</a> ›
      <a href="{{ route('support.index') }}">{{ __('support.title') }}</a> ›
      <a href="{{ route('support.drivers.index') }}">{{ __('drivers.title') }}</a> ›
      <span>{{ $product->model_number }}</span>
    </nav>
    <div class="dl-head">
      @if($product->photo)
        <img class="dl-head-img" src="{{ Storage::disk('public')->url($product->photo) }}" alt="{{ $product->model_number }}">
      @endif
      <div>
        <h1>{{ $title }}</h1>
        @if($trans?->name && $trans->name !== $product->model_number)<p>{{ $trans->name }}</p>@endif
        @if($prodUrl)<p><a href="{{ $prodUrl }}">{{ __('drivers.product_page') }} →</a></p>@endif
      </div>
    </div>
  </div>
</div>

<section class="section">
  <div class="container">

    @if($groups->isEmpty())
    <div class="mb-8 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-line bg-bg-soft px-5 py-4">
      <div class="text-sm text-ink-soft">{{ __('datasheet.official_drivers_hint') }}</div>
      <a href="{{ $product->officialDownloadsUrl() }}" target="_blank" rel="noopener" class="pub-btn pub-btn-primary pub-btn-sm">{{ __('datasheet.official_drivers') }} ↗</a>
    </div>
    @endif

    @if($availableOs->isNotEmpty())
      <nav class="dl-tabs" aria-label="{{ __('drivers.os_filter') }}">
        <span class="dl-tabs-label">{{ __('drivers.os_filter') }}:</span>
        <a href="{{ route('support.drivers.show', $product->slug) }}" class="dl-tab {{ $os ? '' : 'active' }}">{{ __('drivers.all_os') }}</a>
        @foreach(\App\Models\File::OS as $key => $label)
          @if($availableOs->contains($key))
            <a href="{{ route('support.drivers.show', [$product->slug, 'os' => $key]) }}" class="dl-tab {{ $os === $key ? 'active' : '' }}">{{ $label }}</a>
          @endif
        @endforeach
      </nav>
    @endif

    @forelse($groups as $type => $files)
      <h2 class="kb-h2" id="{{ $type }}">{{ __('drivers.group_' . $type) }}</h2>
      <ul class="dl-files">
        @foreach($files as $file)
          @include('support.drivers._file', ['file' => $file, 'type' => null])
        @endforeach
      </ul>
    @empty
      <div class="pub-empty">
        <p>{{ $os ? __('drivers.no_files_os') : __('drivers.no_files') }}</p>
        <a href="{{ $siteSettings->telegram_url ?: 'https://t.me/xprinter_admin_bot' }}" target="_blank" rel="noopener" class="pub-btn pub-btn-primary pub-btn-sm">{{ __('drivers.ask_telegram') }}</a>
      </div>
    @endforelse

    @if($guides->isNotEmpty())
      <h2 class="kb-h2">{{ __('drivers.guides') }}</h2>
      <div class="kb-grid">
        @foreach($guides as $article)
          @include('support._card', ['article' => $article])
        @endforeach
      </div>
    @endif

    <p class="kb-more"><a href="{{ route('support.drivers.index') }}">← {{ __('drivers.all_models') }}</a></p>
  </div>
</section>
@endsection
