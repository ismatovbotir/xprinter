@extends('layouts.app')
@php
    $locale = app()->getLocale();
    $text = __("solutions.items.{$solution}");
    $json = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
    $url = fn ($p) => route('products.show', [$p->category->slug, $p->slug]);
    $cards = $groups->pluck('models')->flatten();
@endphp
@section('title', $text['title'])
@section('description', $text['sub'])
@section('og_title', $text['title'])
@section('og_description', $text['sub'])
@if($groups->isEmpty())
@section('robots', 'noindex, follow')
@endif

@push('schema')
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => __('meta.home'), 'item' => url('/')],
    ['@type' => 'ListItem', 'position' => 2, 'name' => __('solutions.nav'), 'item' => route('solutions.index')],
    ['@type' => 'ListItem', 'position' => 3, 'name' => $text['name'], 'item' => \App\Support\Seo::canonical()],
]], $json) !!}</script>
@if($cards->isNotEmpty())
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'ItemList', 'name' => $text['title'],
    'itemListElement' => $cards->values()->map(fn ($p, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => $url($p), 'name' => $p->model_number])->all()], $json) !!}</script>
@endif
@endpush

@section('content')
<div class="pub-page-header">
    <div class="container">
        <a href="{{ route('solutions.index') }}" class="mb-3 inline-block text-[13px] font-semibold text-blue no-underline hover:underline">← {{ __('solutions.all_link') }}</a>
        <h1>{{ $text['title'] }}</h1>
        <p class="max-w-[62ch]">{{ $text['sub'] }}</p>
    </div>
</div>

<section class="pt-12 sm:pt-16">
    <div class="container">
        <h2 class="mb-6 mt-0 text-2xl font-bold text-ink">{{ __('solutions.tasks') }}</h2>
        <div class="grid gap-4 md:grid-cols-3">
            @foreach($text['tasks'] as $i => $task)
            @php $section = $sections[$info['sections'][$i]] ?? null; @endphp
            <div class="flex flex-col rounded-2xl border border-solid border-line bg-surface p-6">
                <h3 class="m-0 text-lg font-bold text-ink">{{ $task['title'] }}</h3>
                <p class="mb-0 mt-2 text-sm text-muted">{{ $task['text'] }}</p>
                @if($section)
                <a href="{{ route('catalog.category', $section->slug) }}" class="mt-auto pt-4 text-[13px] font-semibold text-blue no-underline hover:underline">{{ $section->name($locale) }} →</a>
                @endif
            </div>
            @endforeach
        </div>
    </div>
</section>

<section class="py-12 sm:py-16">
    <div class="container">
        <h2 class="m-0 text-2xl font-bold text-ink">{{ __('solutions.models') }}</h2>
        @if($groups->isEmpty())
        <p class="mt-3 max-w-[62ch] text-muted">{{ __('solutions.empty') }}</p>
        @else
        <p class="mb-0 mt-2 text-sm text-muted">{{ __('solutions.models_sub') }}</p>
        @foreach($groups as $group)
        <div class="mb-4 mt-8 flex flex-wrap items-baseline justify-between gap-3">
            <h3 class="m-0 text-lg font-bold text-ink">{{ $group['category']->name($locale) }}</h3>
            @if($group['total'] > $group['models']->count())
            <a href="{{ $group['url'] }}" class="text-[13px] font-semibold text-blue no-underline hover:underline">{{ __('solutions.all', ['count' => $group['total']]) }} →</a>
            @endif
        </div>
        <div class="prod-grid">
            @foreach($group['models'] as $product)
            @include('catalog._mini-card', ['rel' => $product, 'summary' => $priceSummaries[$product->id] ?? null, 'heading' => 'h4'])
            @endforeach
        </div>
        @endforeach
        @endif
    </div>
</section>

<section class="bg-bg-soft py-12 sm:py-16">
    <div class="container grid gap-10 lg:grid-cols-[3fr_2fr]">
        <div>
            <h2 class="mb-5 mt-0 text-2xl font-bold text-ink">{{ __('solutions.tips') }}</h2>
            <ol class="m-0 flex list-none flex-col gap-4 p-0">
                @foreach($text['tips'] as $tip)
                <li class="flex gap-3 text-[15px] leading-relaxed text-ink-soft"><span class="grid size-7 shrink-0 place-items-center rounded-full bg-blue-soft font-mono text-xs font-semibold text-blue-deep" aria-hidden="true">{{ $loop->iteration }}</span>{{ $tip }}</li>
                @endforeach
            </ol>
        </div>
        @if($articles->isNotEmpty())
        <div>
            <h2 class="mb-5 mt-0 text-2xl font-bold text-ink">{{ __('solutions.articles') }}</h2>
            <ul class="m-0 flex list-none flex-col gap-2 p-0">
                @foreach($articles as $article)
                <li><a href="{{ route('support.show', $article->slug) }}" class="block rounded-xl border border-solid border-line bg-surface px-4 py-3 text-sm font-semibold text-ink no-underline hover:border-blue hover:text-blue">{{ ($article->translations->firstWhere('lang', $locale) ?? $article->translations->first())?->title }}</a></li>
                @endforeach
            </ul>
        </div>
        @endif
    </div>
</section>

<section class="py-12 sm:py-16">
    <div class="container">
        <h2 class="mb-5 mt-0 text-2xl font-bold text-ink">{{ __('solutions.others') }}</h2>
        <div class="grid grid-cols-2 gap-3 md:grid-cols-4">
            @foreach(array_diff(array_keys(\App\Support\Solutions::ALL), [$solution]) as $key)
            @include('solutions._tile', ['key' => $key, 'heading' => 'h3', 'count' => null])
            @endforeach
        </div>
    </div>
</section>
@include('solutions._ask')
@endsection
