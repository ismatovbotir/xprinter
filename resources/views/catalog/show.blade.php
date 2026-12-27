@extends('layouts.app')
@php
  $locale = app()->getLocale();
  $trans  = $product->translations->firstWhere('lang', $locale)
         ?? $product->translations->firstWhere('lang', 'uz');
  $catTrans = $product->category?->translations->firstWhere('lang', $locale)
           ?? $product->category?->translations->firstWhere('lang', 'uz');

  $paramRows    = $product->parameterRows();
  $specRows     = $paramRows->where('variant', false);
  $variantRows  = $paramRows->where('variant', true);
  $tr = fn ($model) => $model?->translations->firstWhere('lang', $locale)?->name
                    ?? $model?->translations->firstWhere('lang', 'uz')?->name;
@endphp
@section('title',       $trans?->seo_title ?: ($trans?->name ?? $product->model_number))
@section('description', $trans?->seo_description ?: ($trans?->description
    ? Str::limit(strip_tags($trans->description), 160)
    : ($product->isPart() ? "{$product->model_number} — ".__('parts.seo') : "Xprinter {$product->model_number} — O'zbekistonda rasmiy kafolat bilan sotib oling")))
@section('keywords',    "xprinter {$product->model_number}, {$product->model_number} narxi, {$product->model_number} toshkent, termoprinter sotib olish")
@section('og_type',     'product')
@section('og_title',    ($trans?->name ?? $product->model_number) . ' — Xprinter.uz')
@section('og_description', $trans?->description
    ? Str::limit(strip_tags($trans->description), 160)
    : ($product->isPart() ? "{$product->model_number} — ".__('parts.seo') : "Xprinter {$product->model_number} — O'zbekistondagi rasmiy distribyutorlardan, 12 oy kafolat"))
@section('og_image',    $product->photo ? url(Storage::disk('public')->url($product->photo)) : url('/images/og-default.jpg'))

@push('schema')
@php
    $breadcrumbs = [
        ['@type'=>'ListItem','position'=>1,'name'=>'Bosh sahifa','item'=>url('/')],
        ['@type'=>'ListItem','position'=>2,'name'=>'Katalog','item'=>route('catalog')],
    ];
    if ($product->category) {
        $breadcrumbs[] = ['@type'=>'ListItem','position'=>3,
            'name' => $catTrans?->name ?? $product->category->slug,
            'item' => route('catalog.category', $product->category->slug)];
        $breadcrumbs[] = ['@type'=>'ListItem','position'=>4,
            'name' => $trans?->name ?? $product->model_number,
            'item' => url()->current()];
    } else {
        $breadcrumbs[] = ['@type'=>'ListItem','position'=>3,
            'name' => $trans?->name ?? $product->model_number,
            'item' => url()->current()];
    }

    $productSchema = array_filter([
        '@context'     => 'https://schema.org',
        '@type'        => 'Product',
        'name'         => $trans?->name ?? $product->model_number,
        'description'  => $trans?->description ? strip_tags($trans->description) : null,
        'model'        => $product->model_number,
        'sku'          => $product->model_number,
        'image'        => $product->photo ? url(Storage::disk('public')->url($product->photo)) : null,
        'url'          => url()->current(),
        'brand'        => ['@type'=>'Brand','name'=>'Xprinter'],
        'manufacturer' => ['@type'=>'Organization','name'=>'Xprinter Group','url'=>'https://www.xprintertech.com'],
        'offers'       => (function () use ($offers, $product) {
            $priced = $offers->where('available', true)->pluck('price')->filter();
            $base = [
                'priceCurrency' => 'UZS',
                'url'           => url()->current(),
                'areaServed'    => ['@type' => 'Country', 'name' => 'Uzbekistan'],
            ] + ($product->isPart() ? [] : ['warranty' => '12 months']);
            if ($priced->isEmpty()) {
                return ['@type' => 'Offer', 'availability' => 'https://schema.org/PreOrder'] + $base;
            }
            return [
                '@type'        => 'AggregateOffer',
                'lowPrice'     => $priced->min(),
                'highPrice'    => $priced->max(),
                'offerCount'   => $priced->count(),
                'availability' => 'https://schema.org/InStock',
            ] + $base;
        })(),
    ]);
@endphp
<script type="application/ld+json">{!! json_encode($productSchema, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
<script type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>$breadcrumbs], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')

@php
  $productName = $trans?->name ?? $product->model_number;
  $mainPhoto   = $product->photos->first()?->url ?? ($product->photo ? Storage::disk('public')->url($product->photo) : null);
@endphp

<div class="container">
  <div class="prod-detail">

    {{-- LEFT: Image --}}
    <div class="prod-gallery">
      <div class="prod-detail-img" id="prod-main-img">
        @if($mainPhoto)
          <img src="{{ $mainPhoto }}" alt="{{ $productName }}" width="600" height="600" fetchpriority="high" decoding="async">
        @else
          <div class="prod-detail-img-placeholder">
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <rect x="4" y="7" width="16" height="12" rx="1"/>
              <path d="M7 7V4h10v3M8 11h8M8 14h8"/>
            </svg>
            <span class="prod-detail-img-model">{{ $product->model_number }}</span>
          </div>
        @endif
      </div>

      @if($product->photos->count() > 1)
      <div class="prod-thumbs">
        @foreach($product->photos as $photo)
        <button type="button" class="prod-thumb {{ $loop->first ? 'active' : '' }}" data-src="{{ $photo->url }}"
                aria-label="{{ __('product.photo_n', ['n' => $loop->iteration]) }}"
                aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
          <img src="{{ $photo->url }}" alt="" width="64" height="64" loading="lazy" decoding="async">
        </button>
        @endforeach
      </div>
      @endif
    </div>

    {{-- RIGHT: Info --}}
    <div class="prod-detail-body">

      {{-- Breadcrumb --}}
      <nav class="prod-breadcrumb" aria-label="{{ __('product.breadcrumb') }}">
        <a href="{{ route('home') }}">{{ __('product.home') }}</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('catalog') }}">{{ __('nav.catalog') }}</a>
        @if($catTrans && $product->category)
        <span aria-hidden="true">/</span>
        <a href="{{ route('catalog.category', $product->category->slug) }}">{{ $catTrans->name }}</a>
        @endif
        <span aria-hidden="true">/</span>
        <span class="prod-breadcrumb-current" aria-current="page">{{ $product->model_number }}</span>
      </nav>

      {{-- Category + model --}}
      @if($catTrans)
      <div class="prod-detail-cat">{{ $catTrans->name }}</div>
      @endif

      <div>
        <h1 class="prod-detail-name">{{ $productName }}</h1>
        <div class="prod-detail-model">{{ $product->model_number }}</div>
      </div>

      {{-- Description --}}
      @if($trans?->description)
      <div class="prod-detail-desc">{{ $trans->description }}</div>
      @endif

      {{-- CTA: dealer prices first when there are any; otherwise ask on Telegram --}}
      @php
        $heroPriced = $offers->where('available', true)->whereNotNull('price');
        $heroFrom   = $heroPriced->min('price');
      @endphp
      @if($heroFrom)
      <div class="prod-hero-price"><strong>{{ __('front.price_from', ['price' => \App\Services\Pricing::format($heroFrom)]) }}</strong></div>
      @endif
      <div class="prod-detail-cta">
        @if($heroFrom)
        <a href="#offers" class="pub-btn pub-btn-primary pub-btn-lg">{{ __('offers.title', ['count' => $heroPriced->count()]) }}</a>
        @endif
        <a href="{{ $siteSettings->telegram_url ?: 'https://t.me/xprinter_admin_bot' }}" target="_blank" rel="noopener" class="pub-btn {{ $heroFrom ? 'pub-btn-ghost' : 'pub-btn-primary' }} pub-btn-lg">
          {{ __('product.ask_price') }}
        </a>
        @if($siteSettings->phone)
        <a href="tel:{{ preg_replace('/\s+/', '', $siteSettings->phone) }}" class="pub-btn pub-btn-ghost pub-btn-lg">
          {{ __('home.cta_phone_btn') }}
        </a>
        @endif
        @if($product->category)
        <button type="button" class="pub-btn pub-btn-ghost pub-btn-lg"
                data-datasheet="{{ route('products.datasheet', ['category' => $product->category->slug, 'slug' => $product->slug], false) }}"
                data-busy="{{ __('datasheet.busy') }}" data-error="{{ __('datasheet.error') }}">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="12" y1="18" x2="12" y2="12"/><polyline points="9 15 12 18 15 15"/></svg>
          <span data-label aria-live="polite">{{ __('datasheet.button') }}</span>
        </button>
        @endif
        @if($product->driverTypes()->isNotEmpty())
        <a href="{{ route('support.drivers.show', $product->slug) }}" class="pub-btn pub-btn-ghost pub-btn-lg">{{ __('driver_types.open') }}</a>
        @elseif(! $product->isPart())
        <a href="{{ $product->officialDownloadsUrl() }}" target="_blank" rel="noopener" class="pub-btn pub-btn-ghost pub-btn-lg" title="{{ __('datasheet.official_drivers_hint') }}">
          {{ __('datasheet.official_drivers') }} ↗
        </a>
        @endif
        @if($product->files->isNotEmpty())
        <a href="#downloads" class="pub-btn pub-btn-ghost pub-btn-lg">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
          {{ __('product.downloads') }}
        </a>
        @endif
      </div>

      {{-- Warranty note --}}
      <dl class="prod-facts">
        {{-- The 12-month warranty and "spare parts available" are about printers. --}}
        @foreach($product->isPart() ? [['delivery_val', 'delivery_label']] : [['warranty_val', 'warranty_label'], ['delivery_val', 'delivery_label'], ['parts_val', 'parts_label']] as [$val, $lbl])
        <div class="prod-fact">
          <dt class="prod-fact-label">{{ __("product.$lbl") }}</dt>
          <dd class="prod-fact-val">{{ __("product.$val") }}</dd>
        </div>
        @endforeach
      </dl>

      @if($packing = $product->packing())
      <p class="m-0 text-sm text-ink-soft"><b class="text-ink">{{ __('parts.packing') }}:</b> {{ $packing }}</p>
      @endif

      @if($fits->isNotEmpty())
      <section aria-labelledby="fits-title">
        <h2 class="prod-params-title px-0!" id="fits-title">{{ __('parts.fits') }}</h2>
        <ul class="m-0 mt-3 flex list-none flex-wrap gap-2 p-0">
          @foreach($fits as $printer)
          <li><a href="{{ route('products.show', [$printer->category->slug, $printer->slug]) }}" class="inline-block rounded-full border border-line bg-bg-soft px-3 py-1.5 text-[13px] font-semibold text-ink no-underline hover:border-blue hover:text-blue">{{ $printer->model_number }}</a></li>
          @endforeach
        </ul>
      </section>
      @endif

      {{-- Parameters --}}
      @if($specRows->isNotEmpty())
      <section class="prod-params" aria-labelledby="prod-specs-title">
        <h2 class="prod-params-title" id="prod-specs-title">{{ __('product.specs') }}</h2>
        <dl>
        @foreach($specRows as $row)
        <div class="prod-param-row">
          <dt class="prod-param-key">{{ $tr($row['parameter']) ?? '#' . $row['parameter']?->id }}</dt>
          <dd class="prod-param-val">
            @foreach($row['values'] as $val)
            <span class="prod-param-tag">{{ $tr($val) ?? '—' }}</span>
            @endforeach
          </dd>
        </div>
        @endforeach
        </dl>
      </section>
      @endif

      {{-- Seller-selectable options (is_variant): each dealer offers one of these per listing. --}}
      @if($variantRows->isNotEmpty())
      <section class="prod-params prod-variants" aria-labelledby="prod-variants-title">
        <h2 class="prod-params-title" id="prod-variants-title">{{ __('product.configurations') }}</h2>
        <p class="prod-variants-hint">{{ __('product.configurations_hint') }}</p>
        <dl>
        @foreach($variantRows as $row)
        <div class="prod-param-row">
          <dt class="prod-param-key">{{ $tr($row['parameter']) ?? '#' . $row['parameter']?->id }}</dt>
          <dd class="prod-param-val">
            <ul class="prod-variant-list">
              @foreach($row['values'] as $val)
              <li class="prod-variant-opt">{{ $tr($val) ?? '—' }}</li>
              @endforeach
            </ul>
          </dd>
        </div>
        @endforeach
        </dl>
      </section>
      @endif

    </div>
  </div>

  {{-- Video: a static YouTube preview; the player loads only on click (keeps the page fast). --}}
  @if($ytId = $product->youtubeId())
  <section class="prod-section" id="video" aria-labelledby="video-title">
    <h2 class="prod-section-title" id="video-title">{{ __('product.video') }}</h2>
    <button type="button" class="prod-video" data-yt="{{ $ytId }}" aria-label="{{ __('product.play_video') }}: {{ $product->model_number }}">
      <img src="https://i.ytimg.com/vi/{{ $ytId }}/hqdefault.jpg" alt="" width="480" height="360" loading="lazy" decoding="async">
      <span class="prod-video-play" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg></span>
    </button>
  </section>
  @push('scripts')
  <script>
    document.querySelectorAll('.prod-video[data-yt]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var f = document.createElement('iframe');
        f.src = 'https://www.youtube-nocookie.com/embed/' + btn.dataset.yt + '?autoplay=1&rel=0';
        f.title = btn.getAttribute('aria-label');
        f.allow = 'accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture; fullscreen';
        f.allowFullscreen = true;
        var box = document.createElement('div');
        box.className = 'prod-video';
        box.appendChild(f);
        btn.replaceWith(box);
      }, { once: true });
    });
  </script>
  @endpush
  @endif

  {{-- Full manufacturer spec sheet (master data) --}}
  @if(!empty($product->specs))
  <section class="prod-section" id="full-specs" aria-labelledby="full-specs-title">
    <details class="prod-fullspecs">
      <summary><h2 class="prod-section-title" id="full-specs-title">{{ __('product.full_specs') }}</h2></summary>
      <table class="prod-fullspecs-table">
        @foreach($product->specs as $key => $value)
        <tr><th scope="row">{{ $key }}</th><td>{{ $value }}</td></tr>
        @endforeach
      </table>
    </details>
  </section>
  @endif

  {{-- Downloads --}}
  @php
    $filesByType = $product->files->groupBy(fn($f) => $f->pivot->type);
    $typeLabels  = \App\Models\File::TYPES;
    $langLabels  = ['uz'=>'UZ','ru'=>'RU','en'=>'EN'];
  @endphp
  @if($filesByType->isNotEmpty())
  <section class="prod-section" id="downloads" aria-labelledby="downloads-title">
    <h2 class="prod-section-title" id="downloads-title">{{ __('product.downloads') }}</h2>
    <ul class="prod-files">
      @foreach($filesByType as $type => $files)
        @foreach($files as $file)
        <li>
        <a href="{{ $file->download_url }}" rel="nofollow" class="prod-file">
          <div class="prod-file-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24">
              <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
              <polyline points="14 2 14 8 20 8"/>
              <line x1="12" y1="18" x2="12" y2="12"/><polyline points="9 15 12 18 15 15"/>
            </svg>
          </div>
          <div class="prod-file-info">
            <div class="prod-file-name">{{ $file->name }}</div>
            <div class="prod-file-meta">
              @if($file->version)<span>v{{ $file->version }}</span>@endif
              {{ $file->size_formatted }}
            </div>
          </div>
          <div class="prod-file-tags">
            <span class="prod-file-type">{{ $typeLabels[$type] ?? strtoupper($type) }}</span>
            <span class="prod-file-lang">{{ $langLabels[$file->pivot->language] ?? strtoupper($file->pivot->language) }}</span>
            <svg viewBox="0 0 24 24" aria-hidden="true">
              <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
              <polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
            </svg>
          </div>
        </a>
        </li>
        @endforeach
      @endforeach
    </ul>
    <p class="kb-more"><a href="{{ route('support.drivers.show', $product->slug) }}">{{ __('drivers.all_for_model') }} →</a></p>
  </section>
  @endif

  {{-- Knowledge base: setup & troubleshooting for this model --}}
  @if(isset($supportArticles) && $supportArticles->isNotEmpty())
  <section class="prod-section" id="support" aria-labelledby="support-title">
    <h2 class="prod-section-title" id="support-title">{{ __('support.product_block_title') }}</h2>
    <div class="kb-product-block">
      @foreach($supportArticles as $article)
        @include('support._card', ['article' => $article])
      @endforeach
    </div>
    <p class="kb-more"><a href="{{ route('support.type', ['type' => 'troubleshooting', 'product' => $product->slug]) }}">{{ __('support.product_block_all') }} →</a>
      · <a href="{{ route('support.service', ['model' => $product->slug]) }}">{{ __('service.cta') }} →</a></p>
  </section>
  @endif

  {{-- Dealers and prices --}}
  @php $inStock = $offers->where('available', true); @endphp
  <section class="prod-section" id="offers" aria-labelledby="offers-title">
    <h2 class="prod-section-title" id="offers-title">{{ __('offers.title', ['count' => $offers->count()]) }}</h2>
    @if($offers->isEmpty())
      <p class="partner-muted">{{ __('partners.sellers_empty') }} <a href="{{ route('partners.index') }}">{{ __('partners.title') }} →</a></p>
    @else
      @if($inStock->pluck('price')->filter()->isNotEmpty())
        <p class="offers-from"><strong>{{ __('front.price_from', ['price' => \App\Services\Pricing::format($inStock->pluck('price')->filter()->min())]) }}</strong></p>
      @endif
      <div class="offers-table-wrap">
        <table class="offers-table">
          <thead>
            <tr>
              <th scope="col">{{ __('offers.col_dealer') }}</th>
              <th scope="col">{{ __('offers.col_city') }}</th>
              <th scope="col">{{ __('offers.col_stock') }}</th>
              <th scope="col" class="offers-num">{{ __('offers.col_price') }}</th>
              <th scope="col"><span class="sr-only">{{ __('offers.col_contact') }}</span></th>
            </tr>
          </thead>
          <tbody>
          @foreach($offers as $offer)
            @php $c = $offer['company']; @endphp
            <tr @class(['offers-out' => !$offer['available']])>
              <td data-label="{{ __('offers.col_dealer') }}">
                <a href="{{ route('partners.show', $c->slug) }}" class="offers-dealer">{{ $c->displayName() }}</a>
                @if($c->isAuthorized())
                  <span class="partner-badge partner-badge-auth">✓ {{ __('partners.status_' . $c->manufacturer_status) }}</span>
                @else
                  <span class="partner-badge">{{ __('partners.verified') }}</span>
                @endif
                @if($offer['options'])<div class="mt-1 text-[13px] text-muted">{{ implode(' · ', $offer['options']) }}</div>@endif
              </td>
              <td data-label="{{ __('offers.col_city') }}">{{ implode(', ', $c->cityLabels()) ?: '—' }}</td>
              <td data-label="{{ __('offers.col_stock') }}">
                @if($offer['available'])
                  <span class="offers-stock offers-stock-in">{{ $offer['quantity'] ? __('offers.in_stock_qty', ['n' => $offer['quantity']]) : __('offers.in_stock') }}</span>
                @else
                  <span class="offers-stock">{{ __('offers.out_of_stock') }}</span>
                @endif
              </td>
              <td data-label="{{ __('offers.col_price') }}" class="offers-num">
                @if($offer['price'])
                  <span class="offers-price">{{ \App\Services\Pricing::format($offer['price']) }} {{ __('offers.sum') }}</span>
                  {{-- Only for VAT payers confirmed by an admin; other prices carry no VAT sign. --}}
                  @if($offer['vat'])<span class="offers-vat">{{ __('offers.with_vat') }}</span>@endif
                @else
                  <span class="partner-muted">{{ __('offers.ask') }}</span>
                @endif
              </td>
              <td class="offers-action">
                @if($offer['available'])
                  <a href="#lead" class="pub-btn pub-btn-primary" x-data x-on:click="$dispatch('lead-dealer', { id: @js($c->id) })">{{ __('leads.request') }}</a>
                @endif
                @if($c->phone)
                  <a href="tel:{{ preg_replace('/[^\d+]/', '', $c->phone) }}" class="pub-btn pub-btn-ghost">{{ __('offers.call') }}</a>
                @endif
              </td>
            </tr>
          @endforeach
          </tbody>
        </table>
      </div>
      <p class="partner-muted offers-note">{{ __('offers.note') }}</p>
      <p class="partner-sellers-more"><a href="{{ route('partners.index') }}">{{ __('partners.all_partners') }} →</a></p>
    @endif
  </section>

  {{-- Accessories and spare parts for this printer --}}
  @foreach($partGroups as $group => $parts)
  <section class="prod-section" aria-labelledby="parts-{{ $group }}">
    <h2 class="prod-section-title" id="parts-{{ $group }}">{{ __('parts.for_'.str_replace('-', '_', $group)) }}</h2>
    <div class="prod-grid">
      @foreach($parts as $part)
      @include('catalog._mini-card', ['rel' => $part, 'summary' => $priceSummaries[$part->id] ?? null])
      @endforeach
    </div>
  </section>
  @endforeach

  {{-- Leave a request: one dealer, or every dealer in the buyer's region --}}
  <section class="prod-section" id="lead" aria-labelledby="lead-title">
    <h2 class="prod-section-title" id="lead-title">{{ __('leads.title') }}</h2>
    <p class="lead-intro">{{ $inStock->isNotEmpty() ? __('leads.intro') : __('leads.intro_no_dealers') }}
      <a href="{{ route('support.service', ['model' => $product->slug]) }}">{{ __('service.cta_short') }} →</a></p>
    <livewire:lead-form
      :product-id="$product->id"
      source="product_page"
      :dealers="$inStock->mapWithKeys(fn ($o) => [$o['company']->id => $o['company']->displayName()])->all()" />
  </section>

  {{-- B2B: invite dealers / service centers --}}
  <div class="prod-section">
    @include('partials.dealer-cta', ['title' => __('product.dealer_title'), 'text' => __('product.dealer_text')])
  </div>

  {{-- Related products --}}
  @if($related->isNotEmpty())
  <section class="prod-section" aria-labelledby="related-title">
    <h2 class="prod-section-title" id="related-title">{{ __('product.related') }}</h2>
    <div class="prod-grid">
      @foreach($related as $rel)
      @include('catalog._mini-card', ['rel' => $rel, 'summary' => $priceSummaries[$rel->id] ?? null])
      @endforeach
    </div>
  </section>
  @endif

</div>

@push('scripts')
@vite('resources/js/datasheet.js')
<script>
  // Gallery: swap main image from thumbnails
  document.querySelectorAll('.prod-thumb').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var main = document.querySelector('#prod-main-img img');
      if (main) main.src = btn.dataset.src;
      document.querySelectorAll('.prod-thumb').forEach(function (b) {
        b.classList.toggle('active', b === btn);
        b.setAttribute('aria-pressed', b === btn ? 'true' : 'false');
      });
    });
  });
</script>
@endpush

@endsection
