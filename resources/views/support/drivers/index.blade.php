@extends('layouts.app')
@section('title', __('drivers.title'))
@section('description', __('drivers.meta_description'))
@section('og_title', __('drivers.title') . ' — Xprinter.uz')
@section('og_description', __('drivers.meta_description'))

@push('schema')
<script type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>[
    ['@type'=>'ListItem','position'=>1,'name'=>__('product.home'),'item'=>url('/')],
    ['@type'=>'ListItem','position'=>2,'name'=>__('support.title'),'item'=>route('support.index')],
    ['@type'=>'ListItem','position'=>3,'name'=>__('drivers.title'),'item'=>route('support.drivers.index')],
]], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')
@php $locale = app()->getLocale(); @endphp

<div class="pub-page-header">
  <div class="container">
    <nav class="kb-breadcrumb" aria-label="{{ __('product.breadcrumb') }}">
      <a href="{{ route('home') }}">{{ __('product.home') }}</a> ›
      <a href="{{ route('support.index') }}">{{ __('support.title') }}</a> ›
      <span>{{ __('drivers.title') }}</span>
    </nav>
    <h1>{{ __('drivers.title') }}</h1>
    <p>{{ __('drivers.sub') }}</p>

    <form method="GET" action="{{ route('support.drivers.index') }}" class="kb-search" role="search">
      <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
      @if($active)<input type="hidden" name="category" value="{{ $active->slug }}">@endif
      <input type="search" name="q" value="{{ $q }}" placeholder="{{ __('drivers.search_placeholder') }}" aria-label="{{ __('drivers.search_placeholder') }}">
      <button type="submit" class="pub-btn pub-btn-primary pub-btn-sm">{{ __('support.search') }}</button>
    </form>
  </div>
</div>

<section class="section">
  <div class="container">

    @if($allDrivers->isEmpty())
    <div class="mb-8 flex flex-wrap items-center justify-between gap-4 rounded-xl border border-line bg-bg-soft px-5 py-4">
      <div class="text-sm text-ink-soft">{{ __('datasheet.official_drivers_hint') }}</div>
      <a href="{{ config('services.xprinter.downloads_url') }}" target="_blank" rel="noopener" class="pub-btn pub-btn-primary pub-btn-sm">{{ __('datasheet.official_drivers') }} ↗</a>
    </div>
    @else
      <nav class="dl-tabs" aria-label="{{ __('driver_types.printer_filter') }}">
        @foreach([null, 'receipt', 'label'] as $key)
          <a href="{{ route('support.drivers.index', array_filter(['type' => $key, 'os' => $os, 'q' => $q])) }}" class="dl-tab {{ $type === $key ? 'active' : '' }}" @if($type === $key) aria-current="page" @endif>{{ __('driver_types.'.($key ?? 'all')) }}</a>
        @endforeach
      </nav>
      <nav class="dl-tabs" aria-label="{{ __('drivers.os_filter') }}">
        <span class="dl-tabs-label">{{ __('drivers.os_filter') }}:</span>
        <a href="{{ route('support.drivers.index', array_filter(['type' => $type, 'q' => $q])) }}" class="dl-tab {{ $os ? '' : 'active' }}">{{ __('drivers.all_os') }}</a>
        @foreach(\App\Models\File::OS as $key => $label)
          @if($driverOs->contains($key))
            <a href="{{ route('support.drivers.index', array_filter(['type' => $type, 'os' => $key, 'q' => $q])) }}" class="dl-tab {{ $os === $key ? 'active' : '' }}">{{ $label }}</a>
          @endif
        @endforeach
      </nav>

      @foreach($drivers as $kind => $files)
        <h2 class="kb-h2" id="{{ $kind }}">{{ __('drivers.group_' . $kind) }}</h2>
        <ul class="dl-files">
          @foreach($files as $file)
            @include('support.drivers._file', ['file' => $file, 'type' => null])
          @endforeach
        </ul>
      @endforeach

      @if($drivers->isEmpty() && $q === '')
        <div class="pub-empty"><p>{{ __('drivers.no_files_os') }}</p></div>
      @endif
      @if($products->isNotEmpty())
        <h2 class="kb-h2">{{ __('driver_types.models') }}</h2>
      @endif
    @endif

    @if($tabs->isNotEmpty())
      <nav class="dl-tabs" aria-label="{{ __('drivers.all_models') }}">
        <a href="{{ route('support.drivers.index', array_filter(['q' => $q])) }}" class="dl-tab {{ $active ? '' : 'active' }}" @unless($active) aria-current="page" @endunless>{{ __('drivers.all') }}</a>
        @foreach($tabs as $tab)
          <a href="{{ route('support.drivers.index', array_filter(['category' => $tab->slug, 'q' => $q])) }}"
             class="dl-tab {{ $active?->is($tab) ? 'active' : '' }}" @if($active?->is($tab)) aria-current="page" @endif>{{ $tab->name($locale) }}</a>
        @endforeach
      </nav>
    @endif

    @if($products->isEmpty())
      @if($allDrivers->isEmpty() || ($q !== '' && $drivers->isEmpty()))
      <div class="pub-empty">
        <p>{{ $q !== '' ? __('support.no_results') : __('drivers.no_models') }}</p>
        <a href="{{ $siteSettings->telegram_url ?: 'https://t.me/xprinter_admin_bot' }}" target="_blank" rel="noopener" class="pub-btn pub-btn-primary pub-btn-sm">{{ __('drivers.ask_telegram') }}</a>
      </div>
      @endif
    @else
      <div class="dl-models">
        @foreach($products as $product)
          @php
            $trans = $product->translations->firstWhere('lang', $locale) ?? $product->translations->firstWhere('lang', 'uz');
            $catName = $product->category?->name($locale);
          @endphp
          <a href="{{ route('support.drivers.show', $product->slug) }}" class="dl-model">
            <div class="dl-model-img">
              @if($product->photo)
                <img src="{{ Storage::disk('public')->url($product->photo) }}" alt="{{ $product->model_number }}" loading="lazy">
              @endif
            </div>
            <div class="dl-model-body">
              <div class="dl-model-num">{{ $product->model_number }}</div>
              @if($trans?->name && $trans->name !== $product->model_number)<div class="dl-model-name">{{ $trans->name }}</div>@endif
              <div class="dl-model-meta">
                @if($catName)<span>{{ $catName }}</span>@endif
                @if($product->files_count)<span class="dl-count">{{ __('drivers.files_count', ['n' => $product->files_count]) }}</span>@endif
              </div>
            </div>
          </a>
        @endforeach
      </div>
      @if($products->hasPages())
        <div class="pub-pagination">{{ $products->links() }}</div>
      @endif
    @endif

    @if($popular->isNotEmpty() && $q === '' && !$active)
      <h2 class="kb-h2">{{ __('drivers.popular') }}</h2>
      <ul class="dl-files">
        @foreach($popular as $file)
          @include('support.drivers._file', ['file' => $file, 'type' => $file->products->first()?->pivot->type, 'model' => $file->products->first()?->model_number])
        @endforeach
      </ul>
    @endif

    <p class="kb-more"><a href="{{ route('support.type', 'driver') }}">{{ __('support.type_driver') }}: {{ __('support.type_desc_driver') }} →</a></p>
  </div>
</section>
@endsection
