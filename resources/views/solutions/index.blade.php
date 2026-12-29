@extends('layouts.app')
@section('title', __('solutions.title'))
@section('description', __('solutions.meta'))
@section('og_title', __('solutions.title'))
@section('og_description', __('solutions.meta'))

@push('schema')
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => __('meta.home'), 'item' => url('/')],
    ['@type' => 'ListItem', 'position' => 2, 'name' => __('solutions.nav'), 'item' => route('solutions.index')],
]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endpush

@section('content')
<div class="pub-page-header">
    <div class="container">
        <h1>{{ __('solutions.title') }}</h1>
        <p class="max-w-[62ch]">{{ __('solutions.sub') }}</p>
    </div>
</div>
<section class="section">
    <div class="container">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach(array_keys(\App\Support\Solutions::ALL) as $key)
            @include('solutions._tile', ['key' => $key, 'heading' => 'h2', 'count' => $counts[$key] ?? 0])
            @endforeach
        </div>
    </div>
</section>
@include('solutions._ask')
@endsection
