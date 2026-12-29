@extends('layouts.app')
@section('title', __('front.home_title'))
@section('description', __('front.home_description'))
@section('og_title', __('front.home_title'))
@section('og_description', __('front.home_description'))
@section('keywords', __('meta.keywords'))

@push('schema')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@type": "WebSite",
    "name": "Xprinter.uz",
    "alternateName": ["Xprinter Uzbekistan", "xprinter.uz"],
    "inLanguage": ["uz", "ru", "en"],
    "publisher": {"@id": "{{ url('/') }}#business"},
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
    "name": {!! json_encode(__('front.home_title'), JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!},
    "url": "{{ url('/') }}",
    "breadcrumb": {
        "@type": "BreadcrumbList",
        "itemListElement": [
            {"@type": "ListItem", "position": 1, "name": "{{ __('meta.home') }}", "item": "{{ url('/') }}"}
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

{{-- ═══════════════ HERO: blue stage, printers stand on a light shelf below ═══════════════ --}}
@php
    $locale = app()->getLocale();
    $badges = array_filter($content->badges()) ?: [__('home.badge_warranty'), __('home.badge_distributors'), __('home.badge_delivery')];
@endphp
<section class="relative overflow-hidden bg-linear-to-b from-ink via-blue-deep to-blue pb-10 pt-14 text-center text-white sm:pt-20">
    <div class="pointer-events-none absolute left-1/2 top-24 h-[420px] w-[900px] -translate-x-1/2 rounded-full bg-cyan/25 blur-3xl" aria-hidden="true"></div>
    <div class="container relative">
        <p class="m-0 font-mono text-[11px] font-semibold uppercase tracking-[0.14em] text-white/80">{{ $content->hero_tag ?: __('front.hero_tag') }}</p>
        <h1 class="mx-auto mb-0 mt-4 max-w-4xl text-[clamp(32px,5.4vw,60px)] font-extrabold leading-[1.08] tracking-tight">
            {{ $content->hero_line1 ?: 'Xprinter' }} <em class="not-italic text-[#7FE3FF]">{{ $content->hero_line2 ?: __('home.hero_line2') }}</em><br>
            {{ $content->hero_line3 ?: __('home.hero_line3') }}
        </h1>
        <p class="mx-auto mb-0 mt-5 max-w-2xl text-base leading-relaxed text-white/85 sm:text-lg">{{ $content->hero_subtitle ?: __('front.hero_sub') }}</p>

        <form method="GET" action="{{ route('catalog') }}" role="search" class="mx-auto mt-7 flex max-w-xl gap-2 rounded-full bg-surface p-1.5 shadow-card focus-within:ring-4 focus-within:ring-cyan/50">
            <label for="home-search" class="sr-only">{{ __('front.search_label') }}</label>
            <input type="search" id="home-search" name="search" placeholder="{{ __('front.search_placeholder') }}" enterkeyhint="search" autocomplete="off"
                   class="min-w-0 flex-1 border-0 bg-transparent px-4 font-sans text-[15px] text-ink outline-none">
            <button type="submit" class="pub-btn pub-btn-primary pub-btn-lg">{{ __('front.search') }}</button>
        </form>

        <ul class="mx-auto mb-0 mt-6 flex list-none flex-wrap justify-center gap-x-6 gap-y-2 p-0 text-sm font-medium text-white/90">
            @foreach($badges as $badge)
            <li class="inline-flex items-center gap-2"><svg viewBox="0 0 24 24" class="size-4 shrink-0 fill-none stroke-[#7FE3FF] stroke-3" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>{{ $badge }}</li>
            @endforeach
        </ul>

        {{-- Models picked in Admin → Bosh sahifa. On phones the shelf scrolls sideways. --}}
        @if(count($heroSlides))
        <ul class="mb-0 mt-10 flex list-none snap-x gap-2 overflow-x-auto rounded-3xl bg-surface p-3 text-left shadow-card" aria-label="{{ __('home.hero_models') }}" data-hero-shelf tabindex="0">
            @foreach($heroSlides as $slide)
            <li class="min-w-[158px] flex-1 snap-start">
                <a href="{{ $slide['url'] }}" class="group block h-full rounded-2xl p-3 text-center no-underline transition-colors hover:bg-bg-soft">
                    <span class="flex aspect-square items-center justify-center">
                        @if($slide['photo'])
                        <img src="{{ $slide['photo'] }}" alt="" width="200" height="200" decoding="async" class="max-h-full max-w-full object-contain mix-blend-multiply transition-transform duration-200 group-hover:scale-105 motion-reduce:transition-none">
                        @endif
                    </span>
                    <span class="mt-2 block text-[15px] font-bold text-ink">{{ $slide['model'] }}</span>
                    <span class="block text-xs text-muted">{{ $slide['type'] }}</span>
                    @if($price = $slidePrices[$slide['id']]['from'] ?? null)
                    <span class="mt-1 block text-[13px] font-bold text-blue">{{ __('front.price_from', ['price' => \App\Services\Pricing::format($price)]) }}</span>
                    @endif
                </a>
            </li>
            @endforeach
        </ul>
        @endif
    </div>
</section>

{{-- ═══════════════ BANNERS (Admin → Bannerlar) ═══════════════ --}}
@if($banners->isNotEmpty())
<section class="pt-10" aria-label="{{ __('front.banners') }}">
    <div class="container">
        <ul class="m-0 flex list-none snap-x snap-mandatory gap-4 overflow-x-auto p-0" tabindex="0">
            @foreach($banners as $banner)
            <li class="relative isolate flex min-h-[260px] w-full shrink-0 snap-center flex-col justify-end overflow-hidden rounded-3xl bg-blue-deep p-6 text-white sm:min-h-[380px] sm:p-10">
                @if($banner->image_url)
                <img src="{{ $banner->image_url }}" alt="" loading="lazy" decoding="async" class="absolute inset-0 -z-10 size-full object-cover">
                <span class="absolute inset-0 -z-10 bg-linear-to-t from-ink/80 to-ink/5" aria-hidden="true"></span>
                @endif
                <h2 class="m-0 max-w-2xl text-2xl font-bold sm:text-4xl">{{ $banner->title }}</h2>
                @if($banner->subtitle)<p class="mb-0 mt-2 max-w-xl text-white/85">{{ $banner->subtitle }}</p>@endif
                @if($banner->button_text && $banner->safe_link)
                <p class="mb-0 mt-5"><a href="{{ $banner->safe_link }}" class="pub-btn pub-btn-primary pub-btn-lg">{{ $banner->button_text }}</a></p>
                @endif
            </li>
            @endforeach
        </ul>
    </div>
</section>
@endif

{{-- ═══════════════ CATEGORIES: two large tiles, then three in a row ═══════════════ --}}
<section class="section">
    <div class="container">
        <div class="section-header">
            <div class="section-tag">{{ __('home.categories_tag') }}</div>
            <h2 class="section-title">{{ __('home.categories_title') }}</h2>
            <div class="section-sub">{{ __('home.categories_sub') }}</div>
        </div>

        <div class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-6">
            @foreach($categories as $cat)
            @php $large = $loop->index < 2; @endphp
            <a href="{{ route('catalog.category', $cat->slug) }}"
               class="group isolate flex flex-col overflow-hidden rounded-2xl bg-linear-to-br from-bg-blue to-[#C4DBFA] p-4 no-underline transition-shadow hover:shadow-card sm:p-6 {{ $large ? 'col-span-2 lg:col-span-3' : 'lg:col-span-2' }}">
                <span class="flex items-start justify-between gap-3">
                    <span>
                        <span class="block font-bold tracking-tight text-ink {{ $large ? 'text-xl sm:text-2xl' : 'text-[15px] sm:text-lg' }}">{{ $cat->name($locale) }}</span>
                        <span class="mt-1 block text-[13px] text-ink-soft">{{ __('home.models_count', ['count' => $cat->products_count]) }}</span>
                    </span>
                    <span class="hidden size-9 shrink-0 place-items-center rounded-full bg-surface text-blue transition-colors group-hover:bg-blue group-hover:text-white sm:grid" aria-hidden="true">→</span>
                </span>
                <span class="mt-4 flex flex-1 items-end justify-center gap-1 {{ $large ? 'h-40 sm:h-52' : 'h-28 sm:h-36' }}" aria-hidden="true">
                    @if($cat->image)
                    <img src="{{ $cat->imageUrl() }}" alt="" loading="lazy" decoding="async" class="h-full min-w-0 max-w-full object-contain object-bottom mix-blend-multiply">
                    @else
                    @foreach(array_slice($categoryPhotos[$cat->id] ?? [], 0, $large ? 4 : 2) as $photo)
                    <img src="{{ $photo }}" alt="" width="240" height="240" loading="lazy" decoding="async"
                         class="h-full min-w-0 object-contain object-bottom mix-blend-multiply {{ $large ? 'w-1/4' : 'w-1/2' }}">
                    @endforeach
                    @endif
                </span>
            </a>
            @endforeach
        </div>
    </div>
</section>

{{-- ═══════════════ ACCESSORIES AND SPARE PARTS (shown even while empty: buyers can send a request) ═══════════════ --}}
@if($partRoots->isNotEmpty())
<section class="section" id="parts">
    <div class="container">
        <div class="section-header">
            <div class="section-tag">{{ __('front.parts_tag') }}</div>
            <h2 class="section-title">{{ __('front.parts_title') }}</h2>
            <div class="section-sub">{{ __('front.parts_home_sub') }}</div>
        </div>
        <div class="grid gap-3 sm:gap-4 md:grid-cols-2">
            @foreach($partRoots as $root)
            <div class="rounded-2xl bg-linear-to-br from-bg-blue to-[#C4DBFA] p-5 sm:p-6">
                <h3 class="m-0 text-xl font-bold tracking-tight sm:text-2xl"><a href="{{ route('catalog.category', $root->slug) }}" class="text-ink no-underline hover:text-blue">{{ $root->name($locale) }} →</a></h3>
                <ul class="mb-0 mt-4 flex list-none flex-wrap gap-2 p-0">
                    @foreach($root->children as $child)
                    <li><a href="{{ route('catalog.category', $child->slug) }}" class="inline-block rounded-full bg-surface px-4 py-2 text-[13px] font-semibold text-ink no-underline hover:text-blue"><x-picture :of="$child" icon-first class="mr-1.5 inline-block size-4 align-[-3px] text-blue" />{{ $child->name($locale) }}@if($child->products_count) <span class="text-muted">{{ $child->products_count }}</span>@endif</a></li>
                    @endforeach
                </ul>
            </div>
            @endforeach
        </div>
    </div>
</section>
@endif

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

{{-- ═══════════════ SOLUTIONS: one strip of panels ═══════════════ --}}
@php
    $icons = [
        'shop' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'cafe' => '<path d="M18 8h1a4 4 0 0 1 0 8h-1"/><path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"/><line x1="6" y1="1" x2="6" y2="4"/><line x1="10" y1="1" x2="10" y2="4"/><line x1="14" y1="1" x2="14" y2="4"/>',
        'pharmacy' => '<path d="M3 9a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9z"/><path d="M8 9V7a4 4 0 0 1 8 0v2"/><line x1="12" y1="13" x2="12" y2="17"/>',
        'marketplace' => '<rect x="1" y="3" width="15" height="13" rx="1"/><path d="M16 8h4l3 4v4h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>',
        'medical' => '<path d="M22 12h-4l-3 9L9 3l-3 9H2"/>',
        'courier' => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
    ];
@endphp
<section @class(['section', 'pt-14 sm:pt-20' => $featured->isNotEmpty()])>
    <div class="container">
        <div class="section-header">
            <div class="section-tag">{{ __('home.scenarios_tag') }}</div>
            <h2 class="section-title">{{ __('home.scenarios_title') }}</h2>
            <div class="section-sub">{{ __('home.scenarios_sub') }}</div>
        </div>

        <div class="grid grid-cols-2 gap-px overflow-hidden rounded-3xl bg-white/25 bg-linear-to-br from-ink via-blue-deep to-blue md:grid-cols-3 xl:grid-cols-6">
            @foreach(\App\Models\HomeContent::SCENARIOS as $key => $title)
            <div class="flex min-h-[210px] flex-col p-5 text-white outline outline-1 outline-white/20 xl:min-h-[300px]">
                <span class="grid size-11 place-items-center rounded-xl bg-white/15" aria-hidden="true">
                    <svg viewBox="0 0 24 24" class="size-6 fill-none stroke-white stroke-2" stroke-linecap="round" stroke-linejoin="round">{!! $icons[$key] !!}</svg>
                </span>
                <h3 class="mb-0 mt-auto pt-6 text-base font-bold leading-snug sm:text-lg">{{ __($title) }}</h3>
                <ul class="m-0 mt-2 list-none p-0 text-[13px]">
                    @foreach($scenarioModels[$key] ?? [] as $m)
                    <li><a href="{{ $m['url'] }}" class="inline-block py-1 font-semibold text-[#A9E8FF] no-underline hover:text-white hover:underline">{{ $m['model'] }} →</a></li>
                    @endforeach
                </ul>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ═══════════════ DEALERS AND THEIR TERRITORIES ═══════════════ --}}
@if($dealers->isNotEmpty())
<section class="section section-soft" id="dealers">
    <div class="container">
        <div class="section-header section-header-row">
            <div>
                <div class="section-tag">{{ __('front.dealers_tag') }}</div>
                <h2 class="section-title">{{ __('front.dealers_title') }}</h2>
                <div class="section-sub">{{ __('front.dealers_text') }}</div>
            </div>
            <a href="{{ route('partners.index') }}" class="pub-btn pub-btn-ghost">{{ __('partners.all_partners') }} →</a>
        </div>
        <ul class="mb-6 mt-0 flex list-none flex-wrap gap-2 p-0" aria-label="{{ __('front.territory') }}">
            @foreach($regions as $region)
            <li><a href="{{ route('partners.index', ['region' => $region->id]) }}" class="inline-block rounded-full border border-solid border-line-hi bg-surface px-4 py-2 text-[13px] font-semibold text-ink no-underline hover:border-blue hover:text-blue">{{ $region->translations->firstWhere('lang', $locale)?->name ?? $region->translations->first()?->name }}</a></li>
            @endforeach
        </ul>
        <div class="partner-grid">
            @foreach($dealers as $partner)
            @include('partners._card', ['partner' => $partner])
            @endforeach
        </div>
    </div>
</section>
@endif

{{-- ═══════════════ HOW TO BUY ═══════════════ --}}
<section @class(['section', 'pt-14 sm:pt-20' => $dealers->isNotEmpty()]) id="how-to-buy">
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

{{-- ═══════════════ WHY THE PLATFORM ═══════════════ --}}
@php
    $why = [
        [$modelsCount, 'models'],
        // Before the first offer there is nothing to count.
        $offersCount ? [$offersCount, 'offers'] : [__('front.why_dealers_word'), 'dealers'],
        [$regionsCount, 'regions'],
        [__('front.why_warranty_word'), 'warranty'],
    ];
@endphp
<section class="section pt-14 sm:pt-20" id="about">
    <div class="container">
        <div class="section-header">
            <div class="section-tag">{{ __('front.why_tag') }}</div>
            <h2 class="section-title">{{ __('front.why_title') }}</h2>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($why as [$big, $key])
            <div class="rounded-2xl border border-solid border-line bg-bg-soft p-6 text-center">
                <div class="text-3xl font-extrabold tracking-tight text-blue">{{ $big }}</div>
                <h3 class="mb-0 mt-3 text-[15px] font-bold text-ink">{{ __("front.why_{$key}_title") }}</h3>
                <p class="mb-0 mt-2 text-sm leading-relaxed text-muted">{{ __("front.why_{$key}_text") }}</p>
            </div>
            @endforeach
        </div>
    </div>
</section>

{{-- ═══════════════ STATS ═══════════════ --}}
@php
    $stats = collect($content->statList())->filter(fn($s) => !empty($s['value']))->values();
@endphp
@if($stats->isNotEmpty())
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
@endif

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
