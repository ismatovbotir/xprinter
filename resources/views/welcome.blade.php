@extends('layouts.app')
@section('title', __('front.home_title'))
@section('description', __('front.home_description'))
@section('og_title', __('front.home_title'))
@section('og_description', __('front.home_description'))
@section('keywords', 'termoprinter toshkent, xprinter uzbekistan, chek printer sotib olish, etiket printer narxi, termoprinter kafolat')

@push('schema')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@type": "WebSite",
    "name": "Xprinter.uz",
    "url": "{{ url('/') }}",
    "description": {!! json_encode(__('front.home_description'), JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!},
    "potentialAction": {
        "@type": "SearchAction",
        "target": {
            "@type": "EntryPoint",
            "urlTemplate": "{{ route('catalog') }}?search={search_term_string}"
        },
        "query-input": "required name=search_term_string"
    }
}
</script>
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@type": "WebPage",
    "name": "Xprinter.uz — Bosh sahifa",
    "url": "{{ url('/') }}",
    "breadcrumb": {
        "@type": "BreadcrumbList",
        "itemListElement": [
            {"@type": "ListItem", "position": 1, "name": "Bosh sahifa", "item": "{{ url('/') }}"}
        ]
    }
}
</script>
@endpush

@push('styles')
<style>
/* remove footer top gap — CTA already dark */
.pub-footer { margin-top: 0 !important; }
</style>
@endpush

@section('content')

{{-- ═══════════════ HERO ═══════════════ --}}
<section class="hero">
    <div class="hero-dots"></div>
    <div class="hero-glow"></div>
    <div class="hero-glow-r"></div>

    <div class="container">
        <div class="hero-inner">

            {{-- Left --}}
            @php
                $badges = array_filter($content->badges()) ?: [__('home.badge_warranty'), __('home.badge_distributors'), __('home.badge_delivery')];
            @endphp
            <div class="hero-left">
                <div class="hero-tag">
                    <span class="hero-tag-dot"></span>
                    {{ $content->hero_tag ?: __('front.hero_tag') }}
                </div>

                <h1 class="hero-headline">
                    {{ $content->hero_line1 ?: 'Xprinter' }}<br>
                    <em>{{ $content->hero_line2 ?: __('home.hero_line2') }}</em><br>
                    {{ $content->hero_line3 ?: __('home.hero_line3') }}
                </h1>

                <p class="hero-sub">
                    {{ $content->hero_subtitle ?: __('front.hero_sub') }}
                </p>

                <div class="hero-attrs">
                    @foreach($badges as $badge)
                    <span class="hero-attr">
                        <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
                        {{ $badge }}
                    </span>
                    @endforeach
                </div>

                <form method="GET" action="{{ route('catalog') }}" role="search" class="mb-4 flex max-w-[520px] gap-2 rounded-full border border-solid border-line-hi bg-surface p-1.5 shadow-card focus-within:border-blue">
                    <label for="home-search" class="sr-only">{{ __('front.search_label') }}</label>
                    <input type="search" id="home-search" name="search" placeholder="{{ __('front.search_placeholder') }}" enterkeyhint="search" autocomplete="off"
                           class="min-w-0 flex-1 border-0 bg-transparent px-4 font-sans text-[15px] text-ink outline-none">
                    <button type="submit" class="pub-btn pub-btn-primary pub-btn-lg">{{ __('front.search') }}</button>
                </form>
                <a href="{{ route('catalog') }}" class="text-sm font-semibold text-blue hover:underline">{{ __('home.cta_catalog') }}</a>
            </div>

            {{-- Right: product carousel (products picked in Admin → Bosh sahifa). Swipe / arrows / pills. --}}
            @if(count($heroSlides))
            <div class="hero-spec" data-hero-carousel aria-roledescription="carousel" aria-label="{{ __('home.hero_models') }}">
                <div class="hero-spec-bar">
                    <div class="spec-bar-dots" aria-hidden="true">
                        <span style="background:#FF5F56"></span>
                        <span style="background:#FEBC2E"></span>
                        <span style="background:#28C840"></span>
                    </div>
                    <span class="spec-bar-path">xprinter.uz › catalog › product.scan</span>
                    @if(count($heroSlides) > 1)
                    <div class="spec-nav">
                        <button type="button" class="spec-nav-btn" data-prev aria-label="‹">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                        </button>
                        <button type="button" class="spec-nav-btn" data-next aria-label="›">
                            <svg viewBox="0 0 24 24" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
                        </button>
                    </div>
                    @endif
                </div>

                <div class="spec-track" data-track tabindex="0">
                    @foreach($heroSlides as $i => $slide)
                    <a href="{{ $slide['url'] }}" class="spec-slide" role="group" aria-roledescription="slide"
                       aria-label="{{ $i + 1 }} / {{ count($heroSlides) }}: {{ $slide['model'] }}">
                        <div class="spec-row">
                            <span class="spec-key">MODEL</span>
                            <span class="spec-val blue">{{ $slide['model'] }}</span>
                        </div>
                        @if($slide['type'])
                        <div class="spec-row">
                            <span class="spec-key">TYPE</span>
                            <span class="spec-val">{{ $slide['type'] }}</span>
                        </div>
                        @endif
                        @foreach($slide['specs'] as $key => $value)
                        <div class="spec-row">
                            <span class="spec-key">{{ $key }}</span>
                            <span class="spec-val">{{ $value }}</span>
                        </div>
                        @endforeach
                        <div class="spec-row">
                            <span class="spec-key">STATUS</span>
                            @if($slide['sellers'])
                            <span class="spec-val green">{{ __('home.hero_in_stock', ['n' => $slide['sellers']]) }}</span>
                            @else
                            <span class="spec-val">{{ __('home.hero_on_request') }}</span>
                            @endif
                        </div>
                    </a>
                    @endforeach
                </div>

                <div class="spec-footer">
                    <span class="spec-footer-label">{{ __('home.hero_models') }}</span>
                    <div class="spec-pills">
                        @foreach($heroSlides as $i => $slide)
                        <button type="button" class="spec-pill{{ $i === 0 ? ' is-active' : '' }}" data-goto="{{ $i }}"
                                aria-current="{{ $i === 0 ? 'true' : 'false' }}">{{ $slide['model'] }}</button>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

        </div>
    </div>
</section>

{{-- ═══════════════ CATEGORIES ═══════════════ --}}
<section class="section">
    <div class="container">
        <div class="section-header">
            <div class="section-tag">{{ __('home.categories_tag') }}</div>
            <h2 class="section-title">{{ __('home.categories_title') }}</h2>
            <div class="section-sub">{{ __('home.categories_sub') }}</div>
        </div>

        <div class="home-cat-grid">
            @foreach($categories as $cat)
            @php
                $locale  = app()->getLocale();
                $catName = $cat->translations->firstWhere('lang', $locale)?->name
                        ?? $cat->translations->firstWhere('lang', 'uz')?->name
                        ?? $cat->slug;
            @endphp
            <a href="{{ route('catalog.category', $cat->slug) }}" class="home-cat-card">
                <div class="home-cat-icon" aria-hidden="true">
                    @switch($cat->slug)
                        @case('receipt-printers')
                            <svg viewBox="0 0 24 24"><rect x="4" y="6" width="16" height="14" rx="2"/><path d="M8 6V4h8v2"/><line x1="8" y1="11" x2="16" y2="11"/><line x1="8" y1="14" x2="13" y2="14"/><path d="M4 20l2-2 2 2 2-2 2 2 2-2 2 2"/></svg>
                            @break
                        @case('label-printers')
                            <svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 7V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2"/><line x1="12" y1="12" x2="12" y2="16"/><line x1="10" y1="14" x2="14" y2="14"/></svg>
                            @break
                        @case('mobile-printers')
                            <svg viewBox="0 0 24 24"><rect x="7" y="2" width="10" height="20" rx="2"/><circle cx="12" cy="18" r="1" fill="currentColor" stroke="none"/><line x1="9" y1="7" x2="15" y2="7"/><line x1="9" y1="10" x2="13" y2="10"/></svg>
                            @break
                        @case('wristband-printers')
                            <svg viewBox="0 0 24 24"><rect x="5" y="8" width="14" height="10" rx="2"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/><path d="M9 18v1a3 3 0 0 0 6 0v-1"/></svg>
                            @break
                        @default
                            <svg viewBox="0 0 24 24"><rect x="3" y="7" width="18" height="12" rx="1"/><path d="M7 7V4h10v3"/></svg>
                    @endswitch
                </div>

                <div class="home-cat-name">{{ $catName }}</div>

                <div class="home-cat-meta">
                    <span class="home-cat-count">{{ __('home.models_count', ['count' => $cat->products_count]) }}</span>
                    <span class="cat-arrow" aria-hidden="true">→</span>
                </div>
            </a>
            @endforeach
        </div>
    </div>
</section>

{{-- ═══════════════ POPULAR PRODUCTS ═══════════════ --}}
@if($featured->isNotEmpty())
<section class="section section-soft">
    <div class="container">
        <div class="section-header section-header-row">
            <div>
                <div class="section-tag">{{ __($onSale ? 'front.selling_tag' : 'front.new_tag') }}</div>
                <h2 class="section-title">{{ __($onSale ? 'front.selling_title' : 'front.new_title') }}</h2>
            </div>
            <a href="{{ route('catalog') }}" class="pub-btn pub-btn-ghost">
                {{ __('home.view_all') }}
            </a>
        </div>

        <div class="prod-grid">
            @foreach($featured as $product)
            @include('catalog._mini-card', ['rel' => $product, 'locale' => app()->getLocale(), 'summary' => $priceSummaries[$product->id] ?? null])
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ═══════════════ SCENARIOS ═══════════════ --}}
<section @class(['section', 'pt-14 sm:pt-20' => $featured->isNotEmpty()])>
    <div class="container">
        <div class="section-header">
            <div class="section-tag">{{ __('home.scenarios_tag') }}</div>
            <h2 class="section-title">{{ __('home.scenarios_title') }}</h2>
            <div class="section-sub">{{ __('home.scenarios_sub') }}</div>
        </div>

        <div class="scenario-grid">
            <div class="scenario-card">
                <div class="scenario-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                </div>
                <div class="scenario-name">{{ __('home.scenario_shop') }}</div>
                @if(!empty($scenarioModels['shop']))<div class="scenario-models">@foreach($scenarioModels['shop'] as $m)<a href="{{ $m['url'] }}">{{ $m['model'] }}</a>@if(!$loop->last) · @endif @endforeach</div>@endif
            </div>

            <div class="scenario-card">
                <div class="scenario-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/></svg>
                </div>
                <div class="scenario-name">{{ __('home.scenario_cafe') }}</div>
                @if(!empty($scenarioModels['cafe']))<div class="scenario-models">@foreach($scenarioModels['cafe'] as $m)<a href="{{ $m['url'] }}">{{ $m['model'] }}</a>@if(!$loop->last) · @endif @endforeach</div>@endif
            </div>

            <div class="scenario-card">
                <div class="scenario-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M3 9a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9z"/><path d="M8 9V7a4 4 0 0 1 8 0v2"/><line x1="12" y1="13" x2="12" y2="17"/></svg>
                </div>
                <div class="scenario-name">{{ __('home.scenario_pharmacy') }}</div>
                @if(!empty($scenarioModels['pharmacy']))<div class="scenario-models">@foreach($scenarioModels['pharmacy'] as $m)<a href="{{ $m['url'] }}">{{ $m['model'] }}</a>@if(!$loop->last) · @endif @endforeach</div>@endif
            </div>

            <div class="scenario-card">
                <div class="scenario-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><rect x="1" y="3" width="15" height="13" rx="1"/><path d="M16 8h4l3 4v4h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                </div>
                <div class="scenario-name">{{ __('home.scenario_marketplace') }}</div>
                @if(!empty($scenarioModels['marketplace']))<div class="scenario-models">@foreach($scenarioModels['marketplace'] as $m)<a href="{{ $m['url'] }}">{{ $m['model'] }}</a>@if(!$loop->last) · @endif @endforeach</div>@endif
            </div>

            <div class="scenario-card">
                <div class="scenario-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M22 12h-4l-3 9L9 3l-3 9H2"/></svg>
                </div>
                <div class="scenario-name">{{ __('home.scenario_medical') }}</div>
                @if(!empty($scenarioModels['medical']))<div class="scenario-models">@foreach($scenarioModels['medical'] as $m)<a href="{{ $m['url'] }}">{{ $m['model'] }}</a>@if(!$loop->last) · @endif @endforeach</div>@endif
            </div>

            <div class="scenario-card">
                <div class="scenario-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </div>
                <div class="scenario-name">{{ __('home.scenario_courier') }}</div>
                @if(!empty($scenarioModels['courier']))<div class="scenario-models">@foreach($scenarioModels['courier'] as $m)<a href="{{ $m['url'] }}">{{ $m['model'] }}</a>@if(!$loop->last) · @endif @endforeach</div>@endif
            </div>
        </div>
    </div>
</section>

{{-- ═══════════════ HOW TO BUY ═══════════════ --}}
<section class="section" id="how-to-buy">
    <div class="container">
        <div class="section-header section-header-row">
            <div>
                <div class="section-tag">{{ __('front.buy_tag') }}</div>
                <h2 class="section-title">{{ __('front.buy_title') }}</h2>
            </div>
            <a href="{{ route('partners.index') }}#lead" class="pub-btn pub-btn-primary">{{ __('front.buy_region') }}</a>
        </div>
        <ol class="grid list-none gap-4 p-0 md:grid-cols-3">
            @foreach([1, 2, 3] as $n)
            <li class="rounded-2xl border border-solid border-line bg-surface p-6">
                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-bg-blue text-base font-bold text-blue" aria-hidden="true">{{ $n }}</span>
                <h3 class="mt-4 text-base font-bold text-ink">{{ __("front.buy{$n}_title") }}</h3>
                <p class="mt-1 text-sm text-muted">{{ __("front.buy{$n}_text") }}</p>
            </li>
            @endforeach
        </ol>
    </div>
</section>

{{-- ═══════════════ SERVICE REQUEST ═══════════════ --}}
<section class="section section-soft" id="service">
    <div class="container service-layout">
        <livewire:service-request-form :compact="true" />
        <div class="max-lg:order-first">
            <div class="section-tag">{{ __('services.home_tag') }}</div>
            <h2 class="section-title">{{ __('services.home_title') }}</h2>
            <p class="section-sub">{{ __('services.home_sub') }}</p>
            <ul class="mt-6 flex list-none flex-col gap-3 p-0 text-sm font-medium text-ink-soft">
                @foreach([1, 2, 3] as $n)
                <li class="flex items-start gap-2">
                    <svg viewBox="0 0 24 24" class="mt-0.5 h-4 w-4 shrink-0 fill-none stroke-green stroke-3" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                    {{ __("services.point{$n}") }}
                </li>
                @endforeach
            </ul>
            <p class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('partners.index', ['type' => 'service']) }}" class="pub-btn pub-btn-ghost">{{ __('support.find_service') }}</a>
                <a href="{{ route('support.drivers.index') }}" class="pub-btn pub-btn-ghost">{{ __('front.drivers') }}</a>
            </p>
        </div>
    </div>
</section>

{{-- ═══════════════ WHY US / ABOUT ═══════════════ --}}
<section class="section pt-14 sm:pt-20" id="about">
    <div class="container">
        @include('partials.about-section', ['content' => $content])
    </div>
</section>

{{-- ═══════════════ STATS ═══════════════ --}}
@php
    $stats = collect($content->statList())->filter(fn($s) => !empty($s['value']))->values();
    if ($stats->isEmpty()) {
        $stats = collect([
            ['value' => '5',    'suffix' => '+', 'label' => __('home.stat_years')],
            ['value' => '1000', 'suffix' => '+', 'label' => __('home.stat_installs')],
            ['value' => '24',   'suffix' => 'h', 'label' => __('home.stat_delivery')],
            ['value' => $categories->sum('products_count'), 'suffix' => '', 'label' => __('front.stat_models')],
        ]);
    }
@endphp
<div class="stats-strip">
    <div class="container">
        <div class="stats-grid">
            @foreach($stats as $stat)
            <div class="stat-cell">
                <div class="stat-num">{{ $stat['value'] }}<span>{{ $stat['suffix'] }}</span></div>
                <div class="stat-label">{{ $stat['label'] }}</div>
            </div>
            @endforeach
        </div>
    </div>
</div>

{{-- ═══════════════ CERTS ═══════════════ --}}
<div class="certs-bar">
    <div class="container">
        <div class="certs-inner">
            <span class="certs-label">{{ __('home.certs_label') }}</span>
            <span class="cert-pill">ISO 9001:2015</span>
            <span class="cert-pill">CE</span>
            <span class="cert-pill">FCC</span>
            <span class="cert-pill">RoHS</span>
            <span class="cert-pill">Xprinter Group · 2006</span>
            <span class="cert-pill">{{ __('home.certs_countries') }}</span>
        </div>
    </div>
</div>

{{-- ═══════════════ CTA ═══════════════ --}}
<section class="home-cta">
    <div class="container">
        <div class="home-cta-inner">
            <div class="home-cta-tag">{{ __('home.cta_tag') }}</div>
            <h2 class="home-cta-title">
                {{ __('home.cta_title_line1') }}<br>{{ __('home.cta_title_line2') }}
            </h2>
            <p class="home-cta-sub">
                {{ __('home.cta_sub') }}
            </p>

            <div class="home-cta-btns">
                <a href="{{ $siteSettings->telegram_url ?: 'https://t.me/xprinter_admin_bot' }}" target="_blank" rel="noopener" class="cta-tg">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M21 5L2 12.5l7 1M21 5l-2.5 15L9 13.5M21 5L9 13.5m0 0V19l3.3-3"/>
                    </svg>
                    {{ __('home.cta_telegram_btn') }}
                </a>
                @if($siteSettings->phone)
                <a href="tel:{{ preg_replace('/\s+/', '', $siteSettings->phone) }}" class="cta-phone">
                    <svg viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 12a19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 3.6 1.18h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.91 8.72a16 16 0 0 0 6.06 6.06l.91-.91a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7a2 2 0 0 1 1.72 2.02z"/>
                    </svg>
                    {{ __('home.cta_phone_btn') }}
                </a>
                @endif
            </div>

            <div class="cta-contacts">
                <a class="cta-contact" href="mailto:{{ $siteSettings->email ?: 'info@xprinter.uz' }}">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                    {{ $siteSettings->email ?: 'info@xprinter.uz' }}
                </a>
                <span class="cta-contact">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    {{ $siteSettings->work_time_display ?: __('footer.hours_fallback') }}
                </span>
                <span class="cta-contact">
                    <svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                    {{ $siteSettings->address ?: __('footer.address_fallback') }}
                </span>
            </div>
        </div>
    </div>
</section>

@endsection

@push('scripts')
<script>
// Hero product carousel: native scroll-snap swipe + arrows + pills + gentle autoplay.
document.querySelectorAll('[data-hero-carousel]').forEach(function (root) {
    var track  = root.querySelector('[data-track]');
    var slides = track.children;
    var pills  = root.querySelectorAll('[data-goto]');
    var index  = 0, timer = null;
    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function go(i) {
        index = (i + slides.length) % slides.length;
        track.scrollTo({ left: index * track.clientWidth, behavior: reduce ? 'auto' : 'smooth' });
        mark();
    }
    function mark() {
        pills.forEach(function (p, i) {
            p.classList.toggle('is-active', i === index);
            p.setAttribute('aria-current', i === index ? 'true' : 'false');
        });
    }
    function stop() { clearInterval(timer); timer = null; }
    function start() { if (!reduce && slides.length > 1 && !timer) timer = setInterval(function () { go(index + 1); }, 5000); }

    // Keep the active pill in sync when the user swipes.
    var settle;
    track.addEventListener('scroll', function () {
        clearTimeout(settle);
        settle = setTimeout(function () {
            var i = Math.min(slides.length - 1, Math.round(track.scrollLeft / track.clientWidth));
            if (i !== index) { index = i; mark(); }
        }, 120);
    }, { passive: true });

    pills.forEach(function (p) { p.addEventListener('click', function () { stop(); go(+p.dataset.goto); }); });
    var prev = root.querySelector('[data-prev]'), next = root.querySelector('[data-next]');
    prev && prev.addEventListener('click', function () { stop(); go(index - 1); });
    next && next.addEventListener('click', function () { stop(); go(index + 1); });
    track.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowLeft')  { e.preventDefault(); stop(); go(index - 1); }
        if (e.key === 'ArrowRight') { e.preventDefault(); stop(); go(index + 1); }
    });

    ['mouseenter', 'focusin', 'touchstart'].forEach(function (ev) { root.addEventListener(ev, stop, { passive: true }); });
    root.addEventListener('mouseleave', start);
    start();
});
</script>
@endpush
