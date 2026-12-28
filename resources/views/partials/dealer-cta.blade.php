{{-- Link to the "Become a seller" page. Not on the pages a buyer shops on (home, catalog, product, dealer).
     Optional: $title, $text to override the default copy. --}}
<aside class="dealer-cta" aria-labelledby="dealer-cta-title">
    <div class="dealer-cta-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
    </div>
    <div class="dealer-cta-body">
        <h2 class="dealer-cta-title" id="dealer-cta-title">{{ $title ?? __('join.band_title') }}</h2>
        <p class="dealer-cta-text">{{ $text ?? __('join.band_text') }}</p>
    </div>
    <div class="dealer-cta-actions">
        <a href="{{ route('partners.join') }}" class="pub-btn pub-btn-primary">{{ __('join.more') }} →</a>
    </div>
</aside>
