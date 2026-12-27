{{-- Small product card. $rel: Product with translations and category.translations; $locale. --}}
@php
  $relTrans   = $rel->translations->firstWhere('lang', $locale) ?? $rel->translations->firstWhere('lang', 'uz');
  $relCatTrans = $rel->category?->translations->firstWhere('lang', $locale) ?? $rel->category?->translations->firstWhere('lang', 'uz');
@endphp
<a href="{{ route('products.show', [$rel->category->slug, $rel->slug]) }}" class="prod-card">
  <div class="prod-card-img">
    @if($rel->photo)
      <img src="{{ Storage::disk('public')->url($rel->photo) }}" alt="{{ $relTrans?->name ?? $rel->model_number }}"
           width="400" height="300" loading="lazy" decoding="async">
    @else
      <svg viewBox="0 0 24 24" aria-hidden="true">
        <rect x="4" y="7" width="16" height="12" rx="1"/><path d="M7 7V4h10v3"/>
      </svg>
    @endif
  </div>
  <div class="prod-card-body">
    @if($relCatTrans)
    <div class="prod-card-cat">{{ $relCatTrans->name }}</div>
    @endif
    <h3 class="prod-card-name">{{ $relTrans?->name ?? $rel->model_number }}</h3>
    <div class="prod-card-model">{{ $rel->model_number }}</div>
  </div>
  <div class="prod-card-footer">
    <span class="prod-card-more">{{ __('home.details') }}</span>
    <div class="prod-card-arrow" aria-hidden="true">→</div>
  </div>
</a>
