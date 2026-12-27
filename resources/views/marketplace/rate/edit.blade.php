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
<div class="alert alert-danger mb-4">{{ __('rate.expired_notice', ['rate' => $fmt($rate->rate)]) }}</div>
@endif

<div class="mb-4 grid gap-4 md:grid-cols-2">
    <div class="card p-5">
        <div class="text-[13px] text-muted">{{ __('rate.global') }}</div>
        <div class="mt-1 text-2xl font-bold text-ink">{{ $globalRate ? $fmt($globalRate).' '.__('rate.som') : __('rate.not_set') }}</div>
        @if($globalRate && ! $rate)<div class="mt-1 text-xs font-semibold text-blue">{{ __('rate.in_use') }}</div>@endif
    </div>
    <div class="card p-5">
        <div class="text-[13px] text-muted">{{ __('rate.own') }}</div>
        <div class="mt-1 text-2xl font-bold {{ $active ? 'text-ink' : 'text-muted' }}">{{ $active ? $fmt($rate->rate).' '.__('rate.som') : ($rate ? '—' : __('rate.not_set')) }}</div>
        @if($active)
        <div class="mt-1 text-xs font-semibold text-blue">{{ __('rate.in_use') }}, {{ __('rate.until', ['date' => $rate->expires_at->timezone(\App\Services\PageViews::TIMEZONE)->format('d.m.Y H:i')]) }}</div>
        @elseif($rate)
        <div class="mt-1 text-xs font-semibold text-[#b42318]">{{ __('rate.expired') }}</div>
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
                       value="{{ old('rate', $rate ? ($active ? $rate->rate : '') : $globalRate) }}" placeholder="{{ $rate?->rate ?? 12850 }}">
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
        <div class="text-sm font-semibold text-[#b42318]" id="rate-failed" role="alert" hidden>{{ __('rate.preview_failed') }}</div>
        <div class="text-xs text-muted">{{ __('rate.period', ['days' => $days]) }}</div>
    </div>
</form>

@if($rate)
<form method="POST" action="{{ route('marketplace.rate.destroy') }}" id="rate-remove">@csrf @method('DELETE')</form>
@endif

{{-- Prices before and after; the rate is saved only after "confirm". --}}
<dialog id="rate-dialog" aria-labelledby="rate-dialog-title"
        class="m-auto w-[calc(100%-2rem)] max-w-2xl rounded-2xl border border-line bg-surface p-0 text-ink shadow-card backdrop:bg-ink/45">
    <div class="flex max-h-[85vh] flex-col gap-4 p-6">
        <h2 id="rate-dialog-title" class="m-0 text-lg font-bold text-ink">{{ __('rate.confirm_title') }}</h2>
        <p class="m-0 text-sm text-muted" data-text="{{ __('rate.confirm_text') }}"></p>
        <div class="min-h-0 overflow-auto rounded-xl border border-line">
            <table class="w-full min-w-0">
                <thead class="sticky top-0">
                    <tr>
                        <th class="px-3 sm:px-5">{{ __('rate.item') }}</th>
                        <th class="whitespace-normal px-2 text-right sm:px-5">{{ __('rate.price_now') }}</th>
                        <th class="whitespace-normal px-3 text-right sm:px-5">{{ __('rate.price_new') }}</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
        <div class="flex flex-wrap justify-end gap-3">
            <button type="button" class="btn btn-ghost" data-cancel>{{ __('rate.cancel') }}</button>
            <button type="button" class="btn btn-primary" data-confirm-rate>{{ __('rate.confirm') }}</button>
        </div>
    </div>
</dialog>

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

    const dialog = document.getElementById('rate-dialog'), failed = document.getElementById('rate-failed');
    const text = dialog.querySelector('[data-text]'), rows = dialog.querySelector('tbody');
    let target = null;   // the form waiting for confirmation

    function cell(value, classes) {
        const td = document.createElement('td');
        td.className = classes;
        td.textContent = value;
        return td;
    }

    function show(items) {
        rows.replaceChildren(...items.map(function (item) {
            const tr = document.createElement('tr'), changed = item.old !== item.new;
            const name = cell(item.name, 'px-3 text-sm font-semibold text-ink sm:px-5');
            const model = document.createElement('div');
            model.className = 'font-mono text-[11px] font-normal text-muted';
            model.textContent = item.model + ' · ' + fmt(item.usd) + ' USD';
            name.append(model);
            const price = n => n === null ? '—' : fmt(n);
            tr.append(name,
                cell(price(item.old), 'whitespace-nowrap px-2 text-right text-sm text-muted sm:px-5'),
                cell(price(item.new), 'whitespace-nowrap px-3 text-right text-sm font-semibold sm:px-5 ' + (changed ? 'text-blue' : 'text-muted')));
            return tr;
        }));
        text.textContent = text.dataset.text.replace(':count', items.length);
        dialog.showModal();
    }

    async function ask(event) {
        event.preventDefault();
        target = event.target;
        failed.hidden = true;
        const button = event.submitter;
        if (button) button.disabled = true;
        const data = new FormData(form);
        data.delete('_method');
        if (target !== form) data.set('remove', '1');
        try {
            const res = await fetch(@json(route('marketplace.rate.preview')), { method: 'POST', headers: { Accept: 'application/json' }, body: data });
            // Wrong values: the normal submit is refused too and shows the messages at the fields.
            if (res.status === 422) return target.submit();
            if (!res.ok) throw new Error(res.status);
            const items = (await res.json()).items;
            // Nothing to confirm when no price on the site changes.
            if (!items.some(item => item.old !== item.new)) return target.submit();
            show(items);
        } catch (e) {
            failed.hidden = false;
        } finally {
            if (button) button.disabled = false;
        }
    }

    form.addEventListener('submit', ask);
    document.getElementById('rate-remove')?.addEventListener('submit', ask);
    dialog.querySelector('[data-cancel]').addEventListener('click', () => dialog.close());
    dialog.querySelector('[data-confirm-rate]').addEventListener('click', function () { this.disabled = true; target.submit(); });
})();
</script>
@endsection
