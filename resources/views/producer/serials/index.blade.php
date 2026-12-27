@extends('layouts.producer')
@section('title', __('producer.serials'))
@section('breadcrumb', __('producer.serials'))

@section('content')
@php
    $tones = ['available' => 'bg-blue-soft text-blue-deep', 'sold' => 'bg-[#E0FAF3] text-[#007A5A]', 'registered' => 'bg-bg-blue text-ink', 'warranty_claim' => 'bg-[#FFEBEE] text-[#B0001E]'];
    $filtered = request()->anyFilled(['q', 'product_id', 'status']);
@endphp

<div class="page-header">
    <div>
        <div class="page-title">{{ __('producer.serials') }}</div>
        <div class="page-subtitle">{{ __('producer.serials_count', ['count' => number_format($serials->total(), 0, '.', ' ')]) }}</div>
    </div>
    <a href="{{ route('producer.serials.import') }}" class="btn btn-primary">{{ __('producer.import') }}</a>
</div>

<form method="GET" class="mb-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1fr_auto]">
    <input type="search" name="q" value="{{ request('q') }}" class="form-input" placeholder="{{ __('producer.search') }}" aria-label="{{ __('producer.search') }}">
    <select name="product_id" class="form-input" aria-label="{{ __('producer.model') }}" onchange="this.form.submit()">
        <option value="">{{ __('producer.all_models') }}</option>
        @foreach($products as $product)
        <option value="{{ $product->id }}" @selected(request('product_id') == $product->id)>{{ $product->model_number }}</option>
        @endforeach
    </select>
    <select name="status" class="form-input" aria-label="{{ __('producer.status') }}" onchange="this.form.submit()">
        <option value="">{{ __('producer.all_statuses') }}</option>
        @foreach(array_keys($tones) as $status)
        <option value="{{ $status }}" @selected(request('status') === $status)>{{ __("producer.status_{$status}") }}</option>
        @endforeach
    </select>
    <div class="flex gap-2">
        <button type="submit" class="btn btn-secondary">{{ __('producer.find') }}</button>
        @if($filtered)<a href="{{ route('producer.serials.index') }}" class="btn btn-ghost">{{ __('producer.clear') }}</a>@endif
    </div>
</form>

<div class="card">
    @if($serials->isEmpty())
    <div class="p-12 text-center text-muted">{{ __($filtered ? 'producer.serials_not_found' : 'producer.serials_none') }}</div>
    @else
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>{{ __('producer.search') }}</th>
                    <th>{{ __('producer.model') }}</th>
                    <th>{{ __('producer.status') }}</th>
                    <th>{{ __('producer.warranty_until') }}</th>
                    <th>{{ __('producer.added') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($serials as $serial)
                <tr>
                    <td class="font-mono font-semibold text-ink">{{ $serial->serial_number }}</td>
                    <td>{{ $serial->product->model_number }}</td>
                    <td><span class="inline-block rounded-full px-2.5 py-1 text-xs font-semibold {{ $tones[$serial->status] ?? '' }}">{{ __("producer.status_{$serial->status}") }}</span></td>
                    <td class="text-muted">{{ $serial->warranty_expires_at?->format('d.m.Y') ?? '—' }}</td>
                    <td class="text-muted">{{ $serial->created_at->format('d.m.Y') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="border-t border-line px-5 py-4">{{ $serials->links() }}</div>
    @endif
</div>
@endsection
