@extends('layouts.producer')

@section('content')
@php $n = fn ($v) => number_format($v, 0, '.', ' '); @endphp

<div class="page-header">
    <div>
        <div class="page-title">{{ __('producer.dashboard') }}</div>
        <div class="page-subtitle">{{ __('producer.subtitle') }}</div>
    </div>
</div>

<div class="mb-6 grid grid-cols-2 gap-4 sm:grid-cols-3">
    @foreach(['dealers_active' => $dealerCount, 'dealers_pending' => $pendingCount, 'models' => $productCount] as $label => $value)
    <div class="card p-5">
        <div class="text-sm text-muted">{{ __("producer.{$label}") }}</div>
        <div class="mt-1 text-3xl font-extrabold text-ink">{{ $n($value) }}</div>
    </div>
    @endforeach
</div>

<div class="grid items-start gap-5 lg:grid-cols-2">
    <div class="card">
        <div class="card-header">
            <div class="card-title">{{ __('producer.serials') }}</div>
            <a href="{{ route('producer.serials.import') }}" class="btn btn-primary">{{ __('producer.import') }}</a>
        </div>
        <div class="p-5">
            @foreach(['' => $serialTotal, 'available' => $serialAvailable, 'sold' => $serialSold, 'registered' => $serialRegistered, 'warranty_claim' => $serialClaims] as $status => $value)
            <a href="{{ route('producer.serials.index', array_filter(['status' => $status])) }}" class="flex items-center justify-between border-b border-line py-3 text-sm text-ink no-underline last:border-0 hover:text-blue">
                <span>{{ __($status ? "producer.status_{$status}" : 'producer.total') }}</span>
                <span class="font-mono font-semibold">{{ $n($value) }}</span>
            </a>
            @endforeach
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title">{{ __('producer.by_type') }}</div>
        </div>
        <div class="p-5">
            @foreach($byType as $type => $value)
            <div class="flex items-center justify-between border-b border-line py-3 text-sm text-ink last:border-0">
                <span>{{ __("producer.type_{$type}") }}</span>
                <span class="font-mono font-semibold">{{ $n($value) }}</span>
            </div>
            @endforeach
            <div class="mt-3 text-xs text-muted">{{ __('producer.by_type_hint') }}</div>
        </div>
    </div>

    <div class="card lg:col-span-2">
        <div class="card-header"><div class="card-title">{{ __('producer.by_region') }}</div></div>
        <div class="grid gap-x-10 p-5 sm:grid-cols-2">
            @foreach($byRegion as $region)
            <div class="flex items-center justify-between gap-4 border-b border-line py-3 text-sm {{ $region['count'] ? 'text-ink' : 'text-muted' }}">
                <span>{{ $region['name'] }}</span>
                <span class="font-mono font-semibold">{{ $n($region['count']) }}</span>
            </div>
            @endforeach
            @if($noRegion)
            <div class="flex items-center justify-between gap-4 border-b border-line py-3 text-sm text-ink">
                <span>{{ __('producer.no_region') }}</span>
                <span class="font-mono font-semibold">{{ $n($noRegion) }}</span>
            </div>
            @endif
        </div>
        <div class="px-5 pb-5 text-xs text-muted">{{ __('producer.by_region_hint') }}</div>
    </div>
</div>
@endsection
