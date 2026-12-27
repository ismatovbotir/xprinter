@extends('layouts.marketplace')
@section('title', __('rate.title'))
@section('breadcrumb', __('rate.title'))

@php
    $fmt = fn ($v) => \App\Services\Pricing::format($v);
    $active = (bool) $rate?->isActive();
    $days = \App\Models\Rate::VALID_DAYS;
    $payer = $company->vat_status === 'payer';
    $roundTo = (int) old('round_to', $rate?->round_to ?? 1000);
@endphp

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">{{ __('rate.title') }}</div>
        <div class="page-subtitle">{{ __('rate.subtitle') }}</div>
    </div>
</div>

@if($rate && ! $active)
<div class="alert alert-danger mb-4">{{ __('rate.expired_notice') }}</div>
@endif

<div class="mb-4 grid gap-4 md:grid-cols-2">
    <div class="card p-5">
        <div class="text-[13px] text-muted">{{ __('rate.global') }}</div>
        <div class="mt-1 text-2xl font-bold text-ink">{{ $globalRate ? $fmt($globalRate).' '.__('rate.som') : __('rate.not_set') }}</div>
        @if($globalRate && ! $rate)<div class="mt-1 text-xs font-semibold text-blue">{{ __('rate.in_use') }}</div>@endif
    </div>
    <div class="card p-5">
        <div class="text-[13px] text-muted">{{ __('rate.own') }}</div>
        <div class="mt-1 text-2xl font-bold {{ $rate ? 'text-ink' : 'text-muted' }}">{{ $rate ? $fmt($rate->rate).' '.__('rate.som') : __('rate.not_set') }}</div>
        @if($active)
        <div class="mt-1 text-xs font-semibold text-blue">{{ __('rate.in_use') }}, {{ __('rate.until', ['date' => $rate->expires_at->timezone(\App\Services\PageViews::TIMEZONE)->format('d.m.Y H:i')]) }}</div>
        @elseif($rate)
        <div class="mt-1 text-xs font-semibold text-[#b42318]">{{ __('rate.in_use') }}, {{ __('rate.expired') }}</div>
        @endif
    </div>
</div>

<form method="POST" action="{{ route('marketplace.rate.update') }}" class="card" id="rate-form">
    @csrf
    @method('PUT')
    <div class="card-header"><div class="card-title">{{ __('rate.form_title') }}</div></div>
    <div class="flex flex-col gap-4 p-5">
        <div class="grid gap-4 md:grid-cols-3">
            <div class="form-group">
                <label class="form-label" for="rate">{{ __('rate.one_usd') }} *</label>
                <input id="rate" name="rate" type="text" inputmode="numeric" required class="form-input @error('rate') is-invalid @enderror"
                       value="{{ old('rate', $rate?->rate ?? $globalRate) }}" placeholder="12850">
                @error('rate')<div class="invalid-feedback block">{{ $message }}</div>@enderror
            </div>
            <div class="form-group">
                <label class="form-label" for="round_to">{{ __('rate.round_to') }} *</label>
                <select id="round_to" name="round_to" class="form-input">
                    @foreach(\App\Models\Rate::ROUND_TO as $step)
                    <option value="{{ $step }}" @selected($roundTo === $step)>{{ $fmt($step) }}</option>
                    @endforeach
                </select>
                <div class="mt-1 text-xs text-muted">{{ __('rate.round_hint') }}</div>
                @error('round_to')<div class="invalid-feedback block">{{ $message }}</div>@enderror
            </div>
            <div class="form-group">
                <label class="form-label" for="correction">{{ __('rate.correction') }}</label>
                <input id="correction" name="correction" type="text" class="form-input @error('correction') is-invalid @enderror"
                       value="{{ old('correction', $rate?->correction ?? 0) }}" placeholder="-1">
                <div class="mt-1 text-xs text-muted">{{ __('rate.correction_hint') }}</div>
                @error('correction')<div class="invalid-feedback block">{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="rounded-xl bg-bg-soft px-4 py-3 text-sm text-ink" id="rate-example" aria-live="polite" hidden></div>

        <div class="flex flex-wrap items-center gap-3">
            <button type="submit" class="btn btn-primary">{{ __('rate.save', ['days' => $days]) }}</button>
            @if($rate)
            <button type="submit" form="rate-remove" class="btn btn-ghost">{{ __('rate.remove') }}</button>
            @endif
        </div>
        <div class="text-xs text-muted">{{ __('rate.period', ['days' => $days]) }}</div>
    </div>
</form>

@if($rate)
<form method="POST" action="{{ route('marketplace.rate.destroy') }}" id="rate-remove">@csrf @method('DELETE')</form>
@endif

<script>
(function () {
    // Same steps as Rate::applyRounding(): sum with VAT, nearest step, correction.
    const form = document.getElementById('rate-form'), box = document.getElementById('rate-example');
    const vat = {{ $payer ? 1 + \App\Services\Pricing::VAT_RATE : 1 }};
    const num = name => Number(form.elements[name].value.replace(/\s/g, '') || 0);
    const fmt = n => String(n).replace(/\B(?=(\d{3})+$)/g, '\u00a0');

    function render() {
        const rate = num('rate'), step = num('round_to'), correction = num('correction');
        box.hidden = !(rate > 0) || !Number.isInteger(correction);
        if (box.hidden) return;
        const sum = 100 * rate * vat;
        const rounded = Math.max(Math.round(sum / step), 1) * step;
        box.textContent = @json(__('rate.example')) + ': 100 USD = ' + fmt(Math.round(sum)) + ' → ' + fmt(rounded) + ' → '
            + fmt(rounded + correction) + ' ' + @json(__('rate.som').($payer ? ' ('.__('rate.example_vat').')' : ''));
    }
    form.addEventListener('input', render);
    render();
})();
</script>
@endsection
