<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />

    {{-- ── Favicon ── --}}
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    {{-- ── Primary ── --}}
    <title>@hasSection('title')@yield('title') — {{ __('seo.title_suffix') }}@else{{ __('seo.home_title') }}@endif</title>
    <meta name="description" content="@yield('description', 'Termoprinterlari Xprinter O\'zbekistonda — chek, etiket va mobil printerlar. Rasmiy distribyutorlar va dilerlar tarmog\'i, zavod kafolati, Toshkentda servis markaz.')">
    <meta name="keywords" content="@yield('keywords', 'termoprinter toshkent, chek printer, etiket printer, xprinter uzbekistan, termoprinter narxi, receipt printer uzbekistan')">
    <meta name="robots" content="@yield('robots', 'index, follow')">
    <link rel="canonical" href="{{ url()->current() }}">

    {{-- ── Search console ownership ── --}}
    @if(config('services.google.site_verification'))
    <meta name="google-site-verification" content="{{ config('services.google.site_verification') }}">
    @endif
    @if(config('services.yandex.verification'))
    <meta name="yandex-verification" content="{{ config('services.yandex.verification') }}">
    @endif
    @if(config('services.bing.verification'))
    <meta name="msvalidate.01" content="{{ config('services.bing.verification') }}">
    @endif

    {{-- ── Open Graph ── --}}
    <meta property="og:site_name" content="Xprinter.uz">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('og_title', 'Xprinter.uz — distribyutorlar va dilerlar platformasi')">
    <meta property="og:description" content="@yield('og_description', 'Termoprinterlari Xprinter O\'zbekistonda — chek, etiket va mobil printerlar. Rasmiy distribyutorlar va dilerlar tarmog\'i, zavod kafolati.')">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="@yield('og_image', url('/images/og-default.jpg'))">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="@yield('og_title', 'Xprinter.uz')">
    <meta property="og:locale" content="{{ ['uz'=>'uz_UZ','ru'=>'ru_RU','en'=>'en_US'][app()->getLocale()] ?? 'uz_UZ' }}">

    {{-- ── Twitter Card ── --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:site" content="@xprinter_uz">
    <meta name="twitter:title" content="@yield('og_title', 'Xprinter.uz')">
    <meta name="twitter:description" content="@yield('og_description', 'Termoprinterlari Xprinter O\'zbekistonda.')">
    <meta name="twitter:image" content="@yield('og_image', url('/images/og-default.jpg'))">

    {{-- ── Fonts: self-hosted (resources/css/fonts.css), no third-party round-trips.
         Preload the latin file every page uses above the fold. ── --}}
    @foreach (['manrope'] as $font)
        <link rel="preload" as="font" type="font/woff2" crossorigin
              href="{{ Vite::asset("node_modules/@fontsource-variable/{$font}/files/{$font}-latin-wght-normal.woff2") }}">
    @endforeach

    @vite(['resources/css/public.css'])
    @stack('styles')

    {{-- ── LocalBusiness (all pages) ── --}}
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@type": "LocalBusiness",
        "name": "Xprinter.uz",
        "description": "Xprinter termoprinterlari uchun O'zbekistondagi rasmiy distribyutorlar va dilerlar platformasi. Chek, etiket va mobil printerlar.",
        "url": "{{ url('/') }}",
        @if($siteSettings->phone)
        "telephone": "{{ $siteSettings->phone }}",
        @endif
        "email": "{{ $siteSettings->email ?: 'info@xprinter.uz' }}",
        "logo": "{{ url('/images/logo.png') }}",
        "image": "{{ url('/images/og-default.jpg') }}",
        "priceRange": "$$",
        "currenciesAccepted": "UZS",
        "paymentAccepted": "Cash, Credit Card, Bank Transfer",
        "address": {
            "@type": "PostalAddress",
            "addressCountry": "UZ",
            "addressLocality": "Toshkent",
            "addressRegion": "Toshkent shahri"
            @if($siteSettings->address)
            , "streetAddress": {!! json_encode($siteSettings->address, JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}
            @endif
        },
        "geo": {
            "@type": "GeoCoordinates",
            "latitude": "41.2995",
            "longitude": "69.2401"
        },
        "openingHoursSpecification": {
            "@type": "OpeningHoursSpecification",
            "dayOfWeek": {!! json_encode($siteSettings->work_days_schema ?: ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!},
            "opens": "{{ $siteSettings->work_time_from ?: '09:00' }}",
            "closes": "{{ $siteSettings->work_time_to ?: '18:00' }}"
        },
        "sameAs": ["{{ $siteSettings->telegram_url ?: 'https://t.me/xprinter_admin_bot' }}"]
    }
    </script>

    {{-- ── Page-specific schemas ── --}}
    @stack('schema')

    {{-- ── Analytics ── --}}
    @hasSection('private')
    <meta name="referrer" content="no-referrer">{{-- the secret link stays out of counters and other sites --}}
    @else
    @if(config('services.google.analytics_id'))
    <script async src="https://www.googletagmanager.com/gtag/js?id={{ config('services.google.analytics_id') }}"></script>
    <script>
        window.dataLayer = window.dataLayer || [];
        function gtag(){dataLayer.push(arguments);}
        gtag('js', new Date());
        gtag('config', '{{ config('services.google.analytics_id') }}');
    </script>
    @endif

    @if(config('services.yandex.metrica_id'))
    <script type="text/javascript">
        (function(m,e,t,r,i,k,a){m[i]=m[i]||function(){(m[i].a=m[i].a||[]).push(arguments)};
        m[i].l=1*new Date();
        for (var j = 0; j < document.scripts.length; j++) {if (document.scripts[j].src === r) { return; }}
        k=e.createElement(t),a=e.getElementsByTagName(t)[0],k.async=1,k.src=r,a.parentNode.insertBefore(k,a)})
        (window, document, "script", "https://mc.yandex.ru/metrika/tag.js", "ym");

        ym({{ (int) config('services.yandex.metrica_id') }}, "init", {
            clickmap:true,
            trackLinks:true,
            accurateTrackBounce:true
        });
    </script>
    <noscript><div><img src="https://mc.yandex.ru/watch/{{ (int) config('services.yandex.metrica_id') }}" style="position:absolute; left:-9999px;" alt="" /></div></noscript>
    @endif
    @endif
</head>
<body>

@php
    // On the homepage these scroll to the in-page sections; everywhere else they
    // link to the dedicated pages, since those sections don't exist on other routes.
    $isHome      = request()->routeIs('home');
    $aboutHref   = $isHome ? '#about' : route('about');
    $contactHref = $isHome ? '#contact' : route('contact');
@endphp

{{-- NAV --}}
<a href="#main" class="skip-link">{{ __('nav.skip') }}</a>

@php $telegramUrl = $siteSettings->telegram_url ?: 'https://t.me/xprinter_admin_bot'; @endphp
<nav class="pub-nav" aria-label="{{ __('nav.main') }}">
    <div class="container">
        <div class="pub-nav-inner">
            <a href="{{ route('home') }}" class="pub-logo" aria-label="Xprinter.uz">
                <img src="{{ asset('images/xprinter-logo.png') }}" alt="Xprinter" width="92" height="24" class="pub-logo-img" fetchpriority="high">
            </a>

            <button type="button" class="pub-nav-toggle" aria-expanded="false" aria-controls="pub-nav-menu"
                    aria-label="{{ __('nav.menu') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="4" y1="7" x2="20" y2="7"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="17" x2="20" y2="17"/></svg>
            </button>

            <div class="pub-nav-menu" id="pub-nav-menu">
                <div class="pub-nav-links">
                    <a href="{{ route('catalog') }}"
                       class="pub-nav-link {{ request()->routeIs('catalog*','product*') ? 'active' : '' }}"
                       @if(request()->routeIs('catalog*','product*')) aria-current="page" @endif>
                        {{ __('nav.catalog') }}
                    </a>
                    <a href="{{ route('partners.index') }}"
                       class="pub-nav-link {{ request()->routeIs('partners.index', 'partners.show') ? 'active' : '' }}"
                       @if(request()->routeIs('partners.index', 'partners.show')) aria-current="page" @endif>{{ __('front.dealers') }}</a>
                    <a href="{{ route('support.index') }}"
                       class="pub-nav-link {{ request()->routeIs('support.*') ? 'active' : '' }}"
                       @if(request()->routeIs('support.*')) aria-current="page" @endif>{{ __('nav.support') }}</a>
                    <a href="{{ $aboutHref }}" class="pub-nav-link {{ request()->routeIs('about') ? 'active' : '' }}"
                       @if(request()->routeIs('about')) aria-current="page" @endif>{{ __('nav.about') }}</a>
                    <a href="{{ $contactHref }}" class="pub-nav-link {{ request()->routeIs('contact') ? 'active' : '' }}"
                       @if(request()->routeIs('contact')) aria-current="page" @endif>{{ __('nav.contact') }}</a>
                </div>

                <div class="pub-nav-actions">
                    {{-- Language switcher --}}
                    <div class="pub-lang" role="group" aria-label="{{ __('nav.language') }}">
                        @foreach(['uz' => "O'zbekcha", 'ru' => 'Русский', 'en' => 'English'] as $lang => $langName)
                        <a href="{{ route('lang.switch', $lang) }}" lang="{{ $lang }}" title="{{ $langName }}"
                           class="{{ app()->getLocale() === $lang ? 'active' : '' }}"
                           @if(app()->getLocale() === $lang) aria-current="true" @endif>
                            {{ strtoupper($lang) }}
                        </a>
                        @endforeach
                    </div>

                    @auth
                    <a href="{{ auth()->user()->redirectPath() }}" class="pub-btn pub-btn-ghost pub-btn-sm">
                        {{ __('nav.cabinet') }}
                    </a>
                    @else
                    <a href="{{ route('partners.join') }}" class="pub-nav-link {{ request()->routeIs('partners.join', 'partners.terms') ? 'active' : '' }}"
                       @if(request()->routeIs('partners.join')) aria-current="page" @endif>{{ __('front.for_partners') }}</a>
                    <a href="{{ route('login') }}" class="pub-btn pub-btn-ghost pub-btn-sm">{{ __('nav.login') }}</a>
                    @endauth

                    <a href="{{ $telegramUrl }}" target="_blank" rel="noopener" class="pub-btn pub-btn-tg pub-btn-sm">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 5L2 12.5l7 1M21 5l-2.5 15L9 13.5M21 5L9 13.5m0 0V19l3.3-3"/></svg>
                        Telegram
                    </a>
                </div>
            </div>
        </div>
    </div>
</nav>

{{-- CONTENT --}}
<main id="main" tabindex="-1">
@yield('content')
</main>

{{-- FOOTER --}}
<footer class="pub-footer" id="contact">
    <div class="container">
        <div class="pub-foot-grid">
            <div class="pub-foot-brand">
                <a href="{{ route('home') }}" class="pub-logo">
                    <img src="{{ asset('images/xprinter-logo.png') }}" alt="Xprinter" width="92" height="24" class="pub-logo-img" loading="lazy">
                </a>
                <p>{{ __('footer.tagline') }}</p>
            </div>
            <div class="pub-foot-col">
                <h5>{{ __('footer.catalog_heading') }}</h5>
                <ul>
                    <li><a href="{{ route('catalog') }}">{{ __('footer.all_products') }}</a></li>
                    <li><a href="{{ route('compare') }}">{{ __('compare.title') }}</a></li>
                    <li><a href="{{ route('partners.index') }}">{{ __('front.dealers') }}</a></li>
                    <li><a href="{{ route('catalog.category', 'receipt-printers') }}">{{ __('footer.receipt_printers') }}</a></li>
                    <li><a href="{{ route('catalog.category', 'label-printers') }}">{{ __('footer.label_printers') }}</a></li>
                    <li><a href="{{ route('catalog.category', 'mobile-printers') }}">{{ __('footer.mobile_printers') }}</a></li>
                    @foreach(\App\Models\Category::tree()->whereIn('slug', \App\Models\Category::PART_ROOTS)->where('products_count', '>', 0) as $partRoot)
                    <li><a href="{{ route('catalog.category', $partRoot->slug) }}">{{ $partRoot->name(app()->getLocale()) }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div class="pub-foot-col">
                <h5>{{ __('footer.company_heading') }}</h5>
                <ul>
                    <li><a href="{{ route('support.index') }}">{{ __('nav.support') }}</a></li>
                    <li><a href="{{ route('support.service') }}">{{ __('front.repair') }}</a></li>
                    <li><a href="{{ route('support.drivers.index') }}">{{ __('front.drivers') }}</a></li>
                    <li><a href="{{ $aboutHref }}">{{ __('nav.about') }}</a></li>
                    <li><a href="{{ $contactHref }}">{{ __('nav.contact') }}</a></li>
                    <li><a href="{{ route('partners.join') }}">{{ __('join.cta') }}</a></li>
                    @if(\App\Models\PartnerTerm::current())
                    <li><a href="{{ route('partners.terms') }}">{{ __('terms.title') }}</a></li>
                    @endif
                    <li><a href="{{ route('login') }}">{{ __('nav.login') }}</a></li>
                    <li><a href="{{ route('requests.index') }}">{{ __('track.my') }}</a></li>
                </ul>
            </div>
            <div class="pub-foot-col">
                <h5>{{ __('footer.contact_heading') }}</h5>
                <ul>
                    @if($siteSettings->phone)
                    <li><a href="tel:{{ preg_replace('/\s+/', '', $siteSettings->phone) }}">{{ $siteSettings->phone }}</a></li>
                    @endif
                    <li><a href="{{ $telegramUrl }}" target="_blank" rel="noopener">Telegram: {{ '@' . ($siteSettings->telegram ?: 'xprinter_admin_bot') }}</a></li>
                    @if($siteSettings->whatsapp_url)
                    <li><a href="{{ $siteSettings->whatsapp_url }}" target="_blank" rel="noopener">WhatsApp: {{ $siteSettings->whatsapp }}</a></li>
                    @endif
                    <li><a href="mailto:{{ $siteSettings->email ?: 'info@xprinter.uz' }}">{{ $siteSettings->email ?: 'info@xprinter.uz' }}</a></li>
                    <li class="pub-foot-note">{{ $siteSettings->address ?: __('footer.address_fallback') }}</li>
                    <li class="pub-foot-note">{{ $siteSettings->work_time_display ?: __('footer.hours_fallback') }}</li>
                </ul>
            </div>
        </div>
        <div class="pub-foot-bottom">
            <div>© {{ date('Y') }} Xprinter.uz — {{ __('footer.copyright') }}</div>
            <div class="pub-foot-certs">Xprinter: ISO 9001:2015 · CE · FCC · RoHS</div>
        </div>
    </div>
</footer>

{{-- Comparison list: filled by resources/js/compare.js from this browser's storage --}}
<div id="compare-bar" hidden role="region" aria-label="{{ __('compare.bar') }}" data-url="{{ route('compare') }}" data-full="{{ __('compare.full') }}" data-more="{{ __('compare.more') }}"
     data-groups="{{ json_encode(\App\Models\Category::tree()->reject(fn ($c) => $c->isPart())->mapWithKeys(fn ($c) => [$c->slug => $c->name()])) }}"
     class="fixed bottom-4 left-4 right-24 z-40 mx-auto w-fit max-w-[calc(100%-7rem)] rounded-3xl border border-solid border-line bg-surface p-2 shadow-card">
    <div class="flex items-center gap-2">
        <span class="hidden pl-3 text-[13px] font-bold text-ink sm:inline">{{ __('compare.button') }}:</span>
        <div data-links class="flex min-w-0 gap-2 overflow-x-auto"></div>
        <button type="button" data-compare-clear aria-label="{{ __('compare.clear') }}" title="{{ __('compare.clear') }}"
                class="grid size-9 shrink-0 cursor-pointer place-items-center rounded-full border-0 bg-transparent text-lg leading-none text-muted hover:bg-bg-soft hover:text-ink">×</button>
    </div>
    <div role="status" class="px-3 pb-1 pt-1.5 text-[13px] text-ink-soft empty:hidden"></div>
</div>
@vite(['resources/js/compare.js', 'resources/js/form-feedback.js'])

<livewire:chat-widget />

<script>
    // Mobile nav toggle (no framework needed for one button)
    (function () {
        var btn = document.querySelector('.pub-nav-toggle');
        var nav = document.querySelector('.pub-nav');
        if (!btn || !nav) return;
        function setOpen(open) {
            nav.classList.toggle('is-open', open);
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        btn.addEventListener('click', function () { setOpen(!nav.classList.contains('is-open')); });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && nav.classList.contains('is-open')) { setOpen(false); btn.focus(); }
        });
        document.querySelectorAll('#pub-nav-menu a[href^="#"]').forEach(function (a) {
            a.addEventListener('click', function () { setOpen(false); });
        });
    })();
</script>

<script>
    // Missing product photo → the same printer placeholder cards show when there is no photo.
    document.addEventListener('error', function (e) {
        var img = e.target;
        if (img.tagName !== 'IMG' || !img.closest('.prod-card-img, .dl-model-img')) return;
        img.insertAdjacentHTML('afterend', '<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="7" width="16" height="12" rx="1"/><path d="M7 7V4h10v3M8 11h8M8 14h8"/></svg>');
        img.remove();
    }, true);
</script>
@stack('scripts')
<x-dev-role-switcher />
</body>
</html>
