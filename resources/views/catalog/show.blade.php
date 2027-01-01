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
@php
  $seoName  = $trans?->name ?? $product->model_number;
  $seoTitle = $trans?->seo_title ?: \App\Support\Seo::productTitle($product, $seoName, $offers);
  $seoText  = $trans?->seo_description ?: \App\Support\Seo::productDescription($product, $trans?->description, $offers);
@endphp
@section('title',       $seoTitle)
@section('description', $seoText)
@section('keywords',    __('meta.keywords_for', ['name' => $product->model_number]))
@section('og_type',     'product')
@section('og_title',    $seoTitle . ' — Xprinter.uz')
@section('og_description', $seoText)
@section('og_image',    $product->photo ? url(Storage::disk('public')->url($product->photo)) : url('/images/og-default.jpg'))

@push('schema')
@php
    $breadcrumbs = [
        ['@type'=>'ListItem','position'=>1,'name'=>__('meta.home'),'item'=>url('/')],
        ['@type'=>'ListItem','position'=>2,'name'=>__('nav.catalog'),'item'=>route('catalog')],
    ];
    if ($product->category) {
        $breadcrumbs[] = ['@type'=>'ListItem','position'=>3,
            'name' => $catTrans?->name ?? $product->category->slug,
            'item' => route('catalog.category', $product->category->slug)];
        $breadcrumbs[] = ['@type'=>'ListItem','position'=>4,
            'name' => $trans?->name ?? $product->model_number,
            'item' => \App\Support\Seo::canonical()];
    } else {
        $breadcrumbs[] = ['@type'=>'ListItem','position'=>3,
            'name' => $trans?->name ?? $product->model_number,
            'item' => \App\Support\Seo::canonical()];
    }

    $productSchema = \App\Support\Seo::product($product, $seoName, $trans?->description, $catTrans?->name, $offers,
        $specRows->map(fn ($row) => [(string) $tr($row['parameter']), collect($row['values'])->map($tr)->filter()->implode(', ')])
            ->filter(fn ($row) => $row[0] !== '' && $row[1] !== '')->values()->all(), $fits);
@endphp
<script type="application/ld+json">{!! json_encode($productSchema, JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
<script type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>$breadcrumbs], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
@endpush

@unless($product->is_published)
@section('robots', 'noindex, nofollow')
@endunless

@section('content')
@unless($product->is_published)
<div class="container pt-5">
  <div class="rounded-xl border border-line bg-bg-blue px-5 py-3 text-sm text-ink" role="status">
    <b>Qoralama.</b> Bu sahifani faqat administrator ko'radi.
    <a href="{{ route('admin.products.edit', $product) }}" class="font-semibold text-blue">Tahrirlash</a>
  </div>
</div>
@endunless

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

      {{-- CTA: the dealers' offers; with no offers, a request to dealers --}}
      @php
        $heroPriced = $offers->where('available', true)->whereNotNull('price');
        $heroFrom   = $heroPriced->min('price');
      @endphp
      @if($heroFrom)
      <div class="prod-hero-price"><strong>{{ __('front.price_from', ['price' => \App\Services\Pricing::format($heroFrom)]) }}</strong></div>
      @endif
      <div class="prod-detail-cta">
        @if($offers->isNotEmpty())
        <a href="#offers" class="pub-btn pub-btn-primary pub-btn-lg">{{ __('offers.title', ['count' => $dealers->count()]) }}</a>
        @else
        <a href="#lead" class="pub-btn pub-btn-primary pub-btn-lg">{{ __('leads.title') }}</a>
        @endif
        @include('catalog._compare-button', ['class' => 'px-5 py-3 text-[15px]'])
        @if($product->category)
        {{-- PDF leaflet: one button per language, built in the browser. --}}
        <div class="inline-flex flex-wrap items-center gap-2 rounded-full border border-line-hi py-1.5 pl-5 pr-2" data-datasheet-box>
          <span class="text-[15px] font-semibold text-ink" data-label aria-live="polite">{{ __('datasheet.button') }}</span>
          @foreach(\App\Services\ProductDatasheet::LANGS as $l)
          <button type="button" lang="{{ $l }}" aria-label="{{ __('datasheet.button') }}: {{ strtoupper($l) }}"
            class="cursor-pointer rounded-full border-0 px-3 py-2 font-[inherit] text-[13px] font-bold disabled:opacity-50 {{ $l === $locale ? 'bg-blue text-white' : 'bg-blue-soft text-blue-deep hover:bg-blue hover:text-white' }}"
            data-datasheet="{{ route('products.datasheet', ['category' => $product->category->slug, 'slug' => $product->slug, 'lang' => $l], false) }}"
            data-busy="{{ __('datasheet.busy') }}" data-error="{{ __('datasheet.error') }}">{{ strtoupper($l) }}</button>
          @endforeach
        </div>
        @endif
      </div>

      {{-- Warranty note --}}
      <dl class="prod-facts">
        {{-- The factory warranty and "spare parts available" are about printers. --}}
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
          <dt class="prod-param-key"><x-picture :of="$row['parameter']" class="mr-2 inline-block size-4 align-[-3px] text-blue" />{{ $tr($row['parameter']) ?? '#' . $row['parameter']?->id }}</dt>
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
          <dt class="prod-param-key"><x-picture :of="$row['parameter']" class="mr-2 inline-block size-4 align-[-3px] text-blue" />{{ $tr($row['parameter']) ?? '#' . $row['parameter']?->id }}</dt>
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

  {{-- Tabs: dealers' offers, factory specs, files uploaded in /admin/drivers. #offers, #specs and #files open a tab. --}}
  @php
    $inStock = $offers->where('available', true);
    $specs = \App\Services\ProductDatasheet::specSections($product, $locale);
    $files = $product->driverTypes()->concat($product->files->whereNotNull('file_path'))->unique('id');
    $tabs = array_filter([
        'offers' => __('offers.title', ['count' => $dealers->count()]),
        'specs'  => $specs ? __('front.tab_specs') : null,
        'files'  => $files->isNotEmpty() || ! $product->isPart() ? __('front.tab_files').($files->isNotEmpty() ? " ({$files->count()})" : '') : null,
    ]);
  @endphp
  <section class="prod-section" aria-label="{{ $product->model_number }}"
    x-data="{
      tab: 'offers',
      open(hash) {
        const name = (hash || '').slice(1);
        if (! {{ Js::from(array_keys($tabs)) }}.includes(name)) return;
        this.tab = name;
        this.$nextTick(() => this.$root.scrollIntoView());
      },
      move(step) {
        const all = [...this.$root.querySelectorAll('[role=tab]')];
        const next = all[(all.indexOf(document.activeElement) + step + all.length) % all.length];
        next.focus(); next.click();
      },
    }"
    x-init="open(location.hash)"
    x-on:hashchange.window="open(location.hash)"
    x-on:click.window="$event.target.closest('a[href=\'#offers\']') && open('#offers')">
    <div class="mb-6 flex gap-1 overflow-x-auto border-b border-line" role="tablist">
      @foreach($tabs as $key => $label)
      <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="{{ $key }}"
        aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? 0 : -1 }}"
        x-bind:aria-selected="(tab === '{{ $key }}').toString()" x-bind:tabindex="tab === '{{ $key }}' ? 0 : -1"
        x-on:click="tab = '{{ $key }}'" x-on:keydown.right.prevent="move(1)" x-on:keydown.left.prevent="move(-1)"
        class="-mb-px shrink-0 cursor-pointer whitespace-nowrap border-0 border-b-2 border-solid border-transparent bg-transparent px-4 py-3 font-[inherit] text-[15px] font-bold text-muted hover:text-ink aria-selected:border-blue aria-selected:text-blue">{{ $label }}</button>
      @endforeach
    </div>

    <div class="scroll-mt-40" role="tabpanel" id="offers" aria-labelledby="tab-offers" x-show="tab === 'offers'">
    @if($offers->isEmpty())
      <p class="partner-muted">{{ __('partners.sellers_empty') }} <a href="{{ route('partners.index') }}">{{ __('partners.title') }} →</a></p>
    @else
      @php $shops = \App\Services\Pricing::byLocation($dealers); @endphp
      @if($shops->count() > 1)
      {{-- Works in the browser: the buyer's location is never sent to the site. --}}
      <div class="mb-4 flex flex-wrap items-center gap-2 [&[hidden]]:hidden" id="offers-sort" hidden
           data-km="{{ __('front.sort_km') }}" data-denied="{{ __('front.sort_denied') }}" data-wait="{{ __('front.sort_wait') }}" data-near="{{ __('front.sort_near_hint') }}">
        <span class="mr-1 text-[13px] text-muted">{{ __('catalog.sort') }}:</span>
        @foreach(['place' => __('front.sort_place'), 'price' => __('front.sort_price'), 'near' => __('front.sort_near')] as $key => $label)
        <button type="button" data-sort="{{ $key }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}"
          class="min-h-10 cursor-pointer rounded-full border border-solid border-line-hi bg-surface px-4 py-2 font-[inherit] text-[13px] font-semibold text-ink-soft hover:border-blue hover:text-blue aria-pressed:border-blue aria-pressed:bg-blue aria-pressed:text-white">{{ $label }}</button>
        @endforeach
        @php
          $regions = $dealers->flatMap(fn ($d) => $d['company']->addresses)->pluck('city.region')->filter()->unique('id')
              ->mapWithKeys(fn ($r) => [$r->id => ($r->translations->firstWhere('lang', $locale) ?? $r->translations->first())?->name])->sort();
        @endphp
        @if($regions->count() > 1)
        <select data-region aria-label="{{ __('front.sort_region') }}" class="min-h-10 rounded-full border border-solid border-line-hi bg-surface px-4 py-2 font-[inherit] text-[13px] font-semibold text-ink-soft">
          <option value="">{{ __('front.sort_region') }}</option>
          @foreach($regions as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
        </select>
        @endif
        <span data-status role="status" class="text-[13px] text-muted"></span>
      </div>
      @endif
      <div class="offers-table-wrap">
        <table class="offers-table" id="offers-rows">
          <thead>
            <tr>
              <th scope="col">{{ __('front.col_company') }}</th>
              <th scope="col">{{ __('front.col_location') }}</th>
              <th scope="col">{{ __('front.col_options') }}</th>
              <th scope="col" class="text-right">{{ __('offers.col_price') }}</th>
              <th scope="col"><span class="sr-only">{{ __('offers.col_contact') }}</span></th>
            </tr>
          </thead>
          {{-- One group per dealer's location: its versions (USB, USB + LAN) are rows with their own price and stock. --}}
          @foreach($shops as $dealer)
          @php $c = $dealer['company']; $shop = $dealer['address']; $rows = $dealer['offers']->count(); @endphp
          <tbody data-available="{{ (int) $dealer['available'] }}" data-price="{{ $dealer['price'] }}"
                data-points="{{ json_encode($shop?->latitude !== null ? [[$shop->latitude, $shop->longitude]] : []) }}"
                data-regions="{{ json_encode(array_values(array_filter([$shop?->city?->region_id]))) }}">
          @foreach($dealer['offers'] as $offer)
            <tr @class(['offers-out' => !$offer['available']])>
              @if($loop->first)
              <td data-label="{{ __('front.col_company') }}" rowspan="{{ $rows }}" @class(['align-top!' => $rows > 1])>
                @if($c->logo)<x-company-logo :company="$c" class="float-left mr-3 size-10" />@endif
                <a href="{{ route('partners.show', $c->slug) }}" class="offers-dealer">{{ $c->displayName() }}</a>
                @if($c->isAuthorized())
                  <span class="partner-badge partner-badge-auth">✓ {{ __('partners.status_' . $c->manufacturer_status) }}</span>
                @else
                  <span class="partner-badge">{{ __('partners.verified') }}</span>
                @endif
              </td>
              <td data-label="{{ __('front.col_location') }}" rowspan="{{ $rows }}" @class(['align-top!' => $rows > 1])>@forelse($dealer['places'] as $place)<span class="block">{{ $place }}</span>@empty — @endforelse<span data-distance class="block [&[hidden]]:hidden text-[13px] font-semibold text-blue" hidden></span></td>
              @endif
              <td @if($offer['options']) data-label="{{ __('front.col_options') }}" @endif>
                @foreach($offer['options'] as $option)<span class="block text-[13px]">{{ $option }}</span>@endforeach
              </td>
              <td data-label="{{ __('offers.col_price') }}" class="offers-num">
                @if($offer['price'])
                  <span class="offers-price">{{ \App\Services\Pricing::format($offer['price']) }} {{ __('offers.sum') }}</span>
                  {{-- Only for VAT payers confirmed by an admin; other prices carry no VAT sign. --}}
                  @if($offer['vat'])<span class="offers-vat mt-1 inline-block! rounded-full bg-bg-blue px-2 py-0.5 font-semibold text-blue-deep!">{{ __('offers.with_vat') }}</span>@endif
                  @foreach($offer['units'] as $pack)
                  <span class="mt-1 block text-[13px] text-muted">{{ __('parts.unit_price', ['unit' => $pack['unit']->name(), 'n' => $pack['unit']->quantity]) }}: <b class="whitespace-nowrap text-ink">{{ \App\Services\Pricing::format($pack['price']) }} {{ __('offers.sum') }}</b></span>
                  @endforeach
                @else
                  <span class="partner-muted">{{ __('offers.ask') }}</span>
                @endif
                <span @class(['offers-stock mt-1 block', 'offers-stock-in' => $offer['available']])>{{ ! $offer['available'] ? __('offers.out_of_stock') : ($offer['quantity'] ? __('offers.in_stock_qty', ['n' => $offer['quantity']]) : __('offers.in_stock')) }}</span>
              </td>
              <td class="offers-action">
                @if($offer['available'])
                  <a href="#lead" class="pub-btn pub-btn-primary" x-data x-on:click="$dispatch('lead-dealer', { id: @js($c->id), listing: @js($offer['version'] ? $offer['id'] : null), place: @js($shop?->id) })">{{ __('leads.request') }}</a>
                @endif
              </td>
            </tr>
          @endforeach
          </tbody>
          @endforeach
        </table>
      </div>
      <p class="partner-muted offers-note">{{ __('offers.note') }}</p>
      @if($inStock->isNotEmpty())
      <p class="mb-4 mt-4"><a href="#lead" class="pub-btn pub-btn-ghost" x-on:click="$dispatch('lead-dealer', { id: 'region' })">{{ __('front.buy_region') }}</a></p>
      @endif
      <p class="partner-sellers-more"><a href="{{ route('partners.index') }}">{{ __('partners.all_partners') }} →</a></p>
    @endif
    </div>

    @if(isset($tabs['specs']))
    <div class="scroll-mt-40" role="tabpanel" id="specs" aria-labelledby="tab-specs" x-show="tab === 'specs'" x-cloak>
      <table class="prod-fullspecs-table">
        @foreach($specs as $section)
        @if($section['title'])<tr><th scope="colgroup" colspan="2" class="bg-bg-soft text-ink!">{{ $section['title'] }}</th></tr>@endif
        @foreach($section['rows'] as [$name, $value])
        <tr><th scope="row">{{ $name }}</th><td>{{ $value }}</td></tr>
        @endforeach
        @endforeach
      </table>
    </div>
    @endif

    @if(isset($tabs['files']))
    <div class="scroll-mt-40" role="tabpanel" id="files" aria-labelledby="tab-files" x-show="tab === 'files'" x-cloak>
      @if($files->isEmpty())
      <p class="m-0 text-muted">{{ __('front.files_empty') }}</p>
      @else
      <ul class="dl-files">
        @foreach($files as $file)
          @include('support.drivers._file', ['file' => $file, 'type' => $file->kind ?? $file->pivot?->type])
        @endforeach
      </ul>
      @endif
    </div>
    @endif
  </section>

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

  {{-- Request form in a modal: any link to #lead opens it, and so does the page address with #lead. --}}
  <dialog id="lead" aria-labelledby="lead-title"
    class="m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-xl overflow-y-auto rounded-2xl border border-solid border-line bg-surface p-5 text-ink shadow-card backdrop:bg-ink/45 sm:p-7">
    <div class="mb-3 flex items-start justify-between gap-4">
      <div>
        <h2 class="m-0 text-xl font-bold tracking-tight" id="lead-title">{{ __('leads.title') }}</h2>
        <div class="mt-1 font-mono text-[13px] text-muted">{{ $product->model_number }}</div>
      </div>
      <button type="button" data-lead-close aria-label="{{ __('front.close') }}" class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-full border-0 bg-bg-soft text-xl leading-none text-ink hover:bg-blue-soft">×</button>
    </div>
    <p class="lead-intro">{{ $inStock->isNotEmpty() ? __('leads.intro') : __($product->hasSeller() ? 'leads.intro_no_dealers' : 'requests.platform_intro') }}
      <a href="{{ route('support.service', ['model' => $product->slug]) }}">{{ __('service.cta_short') }} →</a></p>
    <livewire:lead-form
      :product-id="$product->id"
      source="product_page"
      :dealers="$inStock->mapWithKeys(fn ($o) => [$o['company']->id => $o['company']->displayName()])->all()" />
  </dialog>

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
@vite(['resources/js/datasheet.js', 'resources/js/offers-sort.js'])
<script>
  // Request form modal
  (function () {
    var dialog = document.getElementById('lead');
    function open() { if (!dialog.open) dialog.showModal(); }
    document.addEventListener('click', function (e) {
      if (e.target.closest('a[href="#lead"]')) { e.preventDefault(); open(); }
      // A click on the backdrop lands on the dialog element itself, outside its box.
      if (e.target === dialog) {
        var r = dialog.getBoundingClientRect();
        if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) dialog.close();
      }
      if (e.target.closest('[data-lead-close]')) dialog.close();
    });
    if (location.hash === '#lead') open();
  })();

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
