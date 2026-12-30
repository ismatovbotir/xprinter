@extends('layouts.app')
@php
    $locale = app()->getLocale();
    $name   = $partner->displayName();
    $cities = $partner->cityLabels();
    $phones = collect([$partner->phone])->merge($partner->contacts->pluck('number'))->filter()->unique()->values();
    $listings = $partner->companyProducts->filter(fn ($item) => $item->product);
@endphp
@section('title',       $name . ' — ' . __('partners.title'))
@section('description', __('partners.show_meta', ['name' => $name, 'city' => $cities[0] ?? "O'zbekiston"]))

@push('schema')
<script type="application/ld+json">{!! json_encode(array_filter([
    '@context'  => 'https://schema.org',
    '@type'     => 'LocalBusiness',
    'name'      => $name,
    'url'       => \App\Support\Seo::canonical(),
    'telephone' => $phones->first(),
    'logo'      => $partner->logoUrl(),
    'image'     => $partner->logoUrl(),
    'address'   => ($main = $partner->addresses->first(fn ($a) => $a->latitude !== null) ?? $partner->addresses->first()) ? array_filter([
        '@type'           => 'PostalAddress',
        'streetAddress'   => $main->description ?: $main->name,
        'addressLocality' => $main->city?->translations->firstWhere('lang', $locale)?->name,
        'addressCountry'  => 'UZ',
    ]) : null,
    'geo'       => ($pin = $partner->addresses->first(fn ($a) => $a->latitude !== null)) ? [
        '@type' => 'GeoCoordinates', 'latitude' => $pin->latitude, 'longitude' => $pin->longitude,
    ] : null,
]), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')

<div class="pub-page-header">
  <div class="container">
    <nav class="partner-breadcrumb" aria-label="Breadcrumb">
      <a href="{{ route('partners.index') }}">← {{ __('partners.title') }}</a>
    </nav>
    <div class="flex items-center gap-4">
      @if($partner->logo)<x-company-logo :company="$partner" class="size-16 md:size-20" />@endif
      <h1 class="min-w-0 break-words">{{ $name }}</h1>
    </div>
    <div class="partner-head-badges">
      @if($partner->isAuthorized())
        <span class="partner-badge partner-badge-auth">✓ {{ __('partners.status_' . $partner->manufacturer_status) }}</span>
      @else
        <span class="partner-badge">{{ __('partners.verified') }}</span>
      @endif
      @foreach($partner->types ?? [] as $t)
        <span class="partner-type partner-type-{{ $t }}">{{ __('partners.type_' . $t) }}</span>
      @endforeach
    </div>
  </div>
</div>

<div class="container">
  <div class="partner-detail">
    <aside class="partner-contact-card" aria-labelledby="partner-contacts-title">
      <h2 id="partner-contacts-title" class="prod-section-title">{{ __('partners.contacts') }}</h2>

      @if($phones->isNotEmpty())
        <ul class="partner-contact-list">
          @foreach($phones as $phone)
            <li><a href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}" class="pub-btn pub-btn-primary partner-call">📞 {{ $phone }}</a></li>
          @endforeach
        </ul>
      @endif

      @if($partner->addresses->isNotEmpty())
        <h3 class="partner-subtitle">{{ __('partners.addresses') }}</h3>
        <ul class="partner-address-list">
          @foreach($partner->addresses as $address)
            @php
              $cityName = $address->city?->translations->firstWhere('lang', $locale)?->name;
            @endphp
            <li>
              <strong>{{ $cityName }}</strong>
              @if($address->name)<span>{{ $address->name }}</span>@endif
              @if($address->description)<span class="partner-muted">{{ $address->description }}</span>@endif
              @if($address->location)
                <a href="{{ $address->mapUrl() }}" target="_blank" rel="noopener">{{ __('partners.on_map') }}</a>
              @endif
            </li>
          @endforeach
        </ul>
      @endif

      <p class="partner-note">{{ __('front.partner_note') }}</p>

      <h3 class="partner-subtitle" id="lead">{{ __('leads.title_dealer') }}</h3>
      <livewire:lead-form source="partner_page" :company-id="$partner->id" />
    </aside>

    <section aria-labelledby="partner-products-title">
      <h2 id="partner-products-title" class="prod-section-title">{{ __('partners.products', ['count' => $listings->unique('product_id')->count()]) }}</h2>

      @if($listings->isEmpty())
        <div class="pub-empty"><p>{{ __('partners.no_products') }}</p></div>
      @else
        <div class="prod-grid">
          @foreach($listings as $listing)
            @include('catalog._mini-card', ['rel' => $listing->product, 'listing' => $listing, 'vat' => $partner->vat_status === 'payer'])
          @endforeach
        </div>
      @endif
    </section>
  </div>
</div>

@endsection
