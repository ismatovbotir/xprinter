{{--
  Product card for every public list. $rel: Product with translations and category.translations; $locale.
  Optional: $summary (Pricing::summaries row: lowest price and number of dealers),
  $listing (CompanyProduct: this dealer's own price and options), $heading (h2/h3), $eager.
--}}
@php
  $relTrans   = $rel->translations->firstWhere('lang', $locale) ?? $rel->translations->firstWhere('lang', 'uz');
  $relCatTrans = $rel->category?->translations->firstWhere('lang', $locale) ?? $rel->category?->translations->firstWhere('lang', 'uz');
  $heading ??= 'h3';
@endphp
<div class="relative grid min-w-0">
<a href="{{ route('products.show', [$rel->category->slug, $rel->slug]) }}" class="prod-card min-w-0">
  <div class="prod-card-img">
    @if($rel->photo)
      <img src="{{ Storage::disk('public')->url($rel->photo) }}" alt="{{ $relTrans?->name ?? $rel->model_number }}"
           width="400" height="300" @unless($eager ?? false) loading="lazy" @endunless decoding="async">
    @else
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <rect x="4" y="7" width="16" height="12" rx="1"/><path d="M7 7V4h10v3M8 11h8M8 14h8"/>
      </svg>
    @endif
  </div>
  <div class="prod-card-body">
    @if($relCatTrans)
    <div class="prod-card-cat">{{ $relCatTrans->name }}</div>
    @endif
    <{{ $heading }} class="prod-card-name">{{ $relTrans?->name ?? $rel->model_number }}</{{ $heading }}>
    <div class="prod-card-model">{{ $rel->model_number }}</div>
    @if($listing ?? null)
      @if($listing->showcase_price)
      <div class="prod-card-price"><strong>{{ __('front.price', ['price' => \App\Services\Pricing::format($listing->showcase_price)]) }}</strong>@if($vat ?? false) <span class="text-xs">{{ __('offers.with_vat') }}</span>@endif</div>
      @endif
      @if($options = \App\Services\Pricing::options($listing))
      <div class="mt-1 text-xs text-muted">{{ implode(' · ', $options) }}</div>
      @endif
    @elseif($summary ?? null)
      @if($summary['from'])
      <div class="prod-card-price"><strong>{{ __('front.price_from', ['price' => \App\Services\Pricing::format($summary['from'])]) }}</strong></div>
      @endif
      <div class="prod-card-dealers">{{ __('offers.dealers_count', ['count' => $summary['dealers']]) }}</div>
    @endif
  </div>
  <div class="prod-card-footer">
    <span class="prod-card-more">{{ __('home.details') }}</span>
    <div class="prod-card-arrow" aria-hidden="true">→</div>
  </div>
</a>
@include('catalog._compare-button', ['product' => $rel, 'class' => 'absolute right-3 top-3 px-3 py-1.5 text-xs'])
</div>
