@extends('layouts.app')
@section('title', __('join.title'))
@section('description', __('join.meta'))
@section('og_title', __('join.title'))
@section('og_description', __('join.meta'))

@php
    $plan = [
        'months' => max(1, intdiv((int) config('subscription.trial_days'), 30)),
        'price' => \App\Services\Pricing::format($siteSettings->subscriptionPrice()),
    ];
    $faq = collect(__('join.faq'))->map(fn ($item) => ['q' => $item['q'], 'a' => strtr(! \App\Models\SiteSetting::notifies('telegram') && isset($item['a_plain']) ? $item['a_plain'] : $item['a'], [':months' => $plan['months'], ':price' => $plan['price']])]);
    $telegram = $siteSettings->telegram_url ?: 'https://t.me/xprinter_admin_bot';
    $json = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
@endphp

@push('schema')
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $faq->map(fn ($f) => [
    '@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']],
])->values()], $json) !!}</script>
@endpush

@section('content')
<div class="pub-page-header">
    <div class="container py-8">
        <h1 class="max-w-[24ch]">{{ __('join.title') }}</h1>
        <p class="mt-3 max-w-[62ch] text-base">{{ __('join.sub') }}</p>
        <div class="mt-6 flex flex-wrap items-center gap-3">
            @guest
            <a href="{{ route('register') }}" class="pub-btn pub-btn-primary pub-btn-lg">{{ __('join.cta') }} →</a>
            <a href="{{ route('login') }}" class="text-sm font-semibold text-blue hover:underline">{{ __('join.login') }}</a>
            @else
            <a href="{{ auth()->user()->redirectPath() }}" class="pub-btn pub-btn-primary pub-btn-lg">{{ __('nav.cabinet') }} →</a>
            @endguest
        </div>
    </div>
</div>

<section class="section">
    <div class="container">
        <div class="section-header">
            <div class="section-tag">{{ __('join.who_tag') }}</div>
            <h2 class="section-title">{{ __('join.who_title') }}</h2>
        </div>
        <div class="grid gap-4 md:grid-cols-3">
            @foreach(['retail', 'partner', 'service'] as $type)
            <div class="rounded-2xl border border-solid border-line bg-surface p-6">
                <h3 class="text-lg font-bold text-ink">{{ __("join.who.{$type}.title") }}</h3>
                <p class="mt-2 text-sm text-muted">{{ __("join.who.{$type}.text") }}</p>
            </div>
            @endforeach
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="dealers-inner">
            <div>
                <div class="section-tag">{{ __('join.why_tag') }}</div>
                <h2 class="section-title">{{ __('join.why_title') }}</h2>
                <div class="dealer-benefits">
                    @foreach([
                        ['home.benefit1_title', 'home.benefit1_text', '<rect x="3" y="4" width="18" height="16" rx="2"/><line x1="7" y1="9" x2="17" y2="9"/><line x1="7" y1="13" x2="14" y2="13"/>'],
                        ['home.benefit2_title', 'front.benefit_prices_text', '<line x1="12" y1="2" x2="12" y2="22"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>'],
                        ['front.benefit_leads_title', 'front.benefit_leads_text', '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>'],
                        ['home.benefit4_title', 'home.benefit4_text', '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/>'],
                    ] as [$title, $text, $icon])
                    <div class="dealer-benefit">
                        <div class="dealer-benefit-icon"><svg viewBox="0 0 24 24" aria-hidden="true">{!! $icon !!}</svg></div>
                        <div>
                            <h3 class="dealer-benefit-title">{{ __($title) }}</h3>
                            <p class="dealer-benefit-text">{{ $text === 'front.benefit_leads_text' ? \App\Models\SiteSetting::telegramText($text) : __($text) }}</p>
                        </div>
                    </div>
                    @endforeach
                </div>

                <h3 class="mt-10 text-lg font-bold text-ink">{{ __('join.need_title') }}</h3>
                <ul class="mt-4 grid list-none gap-3 p-0 text-sm text-ink-soft sm:grid-cols-2">
                    @foreach([1, 2, 3, 4, 5] as $n)
                    <li class="flex items-start gap-2">
                        <svg viewBox="0 0 24 24" class="mt-0.5 h-4 w-4 shrink-0 fill-none stroke-green stroke-3" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                        {{ __("join.need{$n}") }}
                    </li>
                    @endforeach
                </ul>
                @if(\App\Models\PartnerTerm::current())
                <p class="mt-4"><a href="{{ route('partners.terms') }}" class="text-sm font-semibold text-blue hover:underline">{{ __('join.terms') }} →</a></p>
                @endif
            </div>

            <div class="dealer-steps">
                <h2 class="dealer-steps-title">{{ __('home.steps_title') }}</h2>
                <ol class="dealer-steps-list">
                    @foreach([1, 2, 3] as $n)
                    <li class="dealer-step">
                        <span class="dealer-step-num" aria-hidden="true">0{{ $n }}</span>
                        <div>
                            <div class="dealer-step-title">{{ __($n === 2 ? 'front.step2_title' : "home.step{$n}_title") }}</div>
                            <div class="dealer-step-text">{{ __("front.step{$n}_text") }}</div>
                        </div>
                    </li>
                    @endforeach
                </ol>
                <div class="rounded-xl bg-white/10 p-4">
                    <div class="text-base font-bold text-white">{{ __('front.plan_title', ['months' => $plan['months']]) }}</div>
                    <div class="mt-1 text-sm text-white/80">{{ __('front.plan_text', ['price' => $plan['price']]) }}</div>
                </div>
                @guest
                <a href="{{ route('register') }}" class="pub-btn pub-btn-primary pub-btn-lg pub-btn-block">{{ __('join.cta') }} →</a>
                @else
                <a href="{{ auth()->user()->redirectPath() }}" class="pub-btn pub-btn-primary pub-btn-lg pub-btn-block">{{ __('nav.cabinet') }} →</a>
                @endguest
                <a href="{{ $telegram }}" target="_blank" rel="noopener" class="dealer-steps-link">{{ __('join.question') }}</a>
            </div>
        </div>
    </div>
</section>

<section class="section section-soft">
    <div class="container">
        <h2 class="section-title">{{ __('join.faq_title') }}</h2>
        <div class="mt-6 flex max-w-[860px] flex-col gap-3">
            @foreach($faq as $item)
            <details class="rounded-2xl border border-solid border-line bg-surface p-5" @if($loop->first) open @endif>
                <summary class="cursor-pointer text-base font-bold text-ink">{{ $item['q'] }}</summary>
                <p class="mt-2 text-sm text-ink-soft">{{ $item['a'] }}</p>
            </details>
            @endforeach
        </div>
        @guest
        <div class="mt-10 flex flex-wrap items-center gap-4">
            <h2 class="text-lg font-bold text-ink">{{ __('join.final_title') }}</h2>
            <a href="{{ route('register') }}" class="pub-btn pub-btn-primary pub-btn-lg">{{ __('join.cta') }} →</a>
        </div>
        @endguest
    </div>
</section>
@endsection
