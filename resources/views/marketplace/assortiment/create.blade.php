@extends('layouts.marketplace')
@section('title', __('cabinet.add_product'))
@section('breadcrumb', __('cabinet.assortment'))

@section('content')

<div class="page-header">
    <div>
        <div class="page-title">{{ __('cabinet.add_product') }}</div>
        <div class="page-subtitle">{{ __('cabinet.choose_and_price') }}</div>
    </div>
    <a href="{{ route('marketplace.assortiment.index') }}" class="btn btn-secondary">
        <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
        {{ __('cabinet.back') }}
    </a>
</div>

<div style="display:grid;grid-template-columns:1fr 340px;gap:20px;align-items:start">

    {{-- Left: catalog browse --}}
    <div style="display:flex;flex-direction:column;gap:16px">
        @forelse($categories as $category)
        @php
            $catName = ($category->translations->firstWhere('lang', app()->getLocale()) ?? $category->translations->first())?->name ?? $category->translations->first()?->name;
            if ($category->parent) {
                $catName = (($category->parent->translations->firstWhere('lang', app()->getLocale()) ?? $category->parent->translations->first())?->name ?? $category->parent->slug) . ' › ' . $catName;
            }
            $variantParams = $category->parameters->filter(fn($p) => $p->pivot->is_variant)->map(fn($p) => [
                'id'     => $p->id,
                'name'   => ($p->translations->firstWhere('lang', app()->getLocale()) ?? $p->translations->first())?->name ?? __('cabinet.parameter', ['id' => $p->id]),
                'values' => $p->values->map(fn($v) => [
                    'id'   => $v->id,
                    'name' => ($v->translations->firstWhere('lang', app()->getLocale()) ?? $v->translations->first())?->name ?? "#{$v->id}",
                ])->values(),
            ])->values();
        @endphp
        <div class="card">
            <div class="card-header">
                <div class="card-title">{{ $catName }}</div>
            </div>
            <div style="padding:0 20px 20px">
                @foreach($category->products as $product)
                @php $pName = $product->translation?->name ?? $product->model_number; @endphp
                <label style="display:flex;align-items:center;gap:14px;padding:12px 0;border-bottom:1px solid var(--line);cursor:pointer" id="label-{{ $product->id }}">
                    <input type="radio" name="product_id" value="{{ $product->id }}" form="add-form"
                           data-floor="{{ json_encode(\App\Services\Pricing::floors($product, $company->vat_status, $company->rate)) }}"
                       data-variant-params='{{ json_encode($variantParams) }}'
                           style="width:16px;height:16px;accent-color:var(--blue);flex-shrink:0"
                           onchange="selectProduct(this, {{ Js::from($pName) }}, {{ Js::from($product->model_number) }})">
                    <div style="flex:1;min-width:0">
                        <div style="font-weight:600;color:var(--ink);font-size:14px">{{ $pName }}</div>
                        <div style="font-family:'JetBrains Mono',monospace;font-size:11px;color:var(--muted);margin-top:2px">{{ $product->model_number }}</div>
                    </div>
                </label>
                @endforeach
            </div>
        </div>
        @empty
        <div class="card" style="padding:40px;text-align:center;color:var(--muted)">
            {{ __('cabinet.all_added') }}
        </div>
        @endforelse
    </div>

    {{-- Right: price form --}}
    <div style="position:sticky;top:20px">
        <form method="POST" action="{{ route('marketplace.assortiment.store') }}" id="add-form"
              style="display:flex;flex-direction:column;gap:16px">
            @csrf
            <input type="hidden" name="product_id" id="selected_product_id" value="{{ old('product_id') }}">
            @if(!$company->trial_started_at)
            <input type="hidden" name="subscription_accepted" id="subscription_accepted" value="0">
            <div class="sub-hint">{{ __('subscription.status_not_started') }}</div>
            @error('subscription_accepted')<div class="alert alert-danger" style="margin:0">{{ $message }}</div>@enderror
            @endif

            <div class="card" style="padding:20px">
                <div id="selected-label" style="padding:12px 0 16px;border-bottom:1px solid var(--line);margin-bottom:16px">
                    <div style="font-size:13px;color:var(--muted);text-align:center">
                        {{ __('cabinet.pick_left') }}
                    </div>
                </div>

                <div style="display:flex;flex-direction:column;gap:14px">
                    <div id="variant-fields" style="display:flex;flex-direction:column;gap:14px"></div>

                    <div class="form-group" style="margin:0">
                        <label class="form-label">{{ __('cabinet.currency') }}</label>
                        <select name="currency" class="form-input">
                            <option value="uzs" {{ old('currency', 'uzs') === 'uzs' ? 'selected' : '' }}>{{ __('cabinet.uzs') }}</option>
                            <option value="usd" {{ old('currency') === 'usd' ? 'selected' : '' }}>{{ __('cabinet.usd') }}</option>
                        </select>
                    </div>

                    <div class="form-group" style="margin:0">
                        <label class="form-label">{{ __('cabinet.price_retail') }}</label>
                        <input type="number" name="price_retail" class="form-input @error('price_retail') is-invalid @enderror"
                               value="{{ old('price_retail') }}" placeholder="0" min="1" step="1">
                        @error('price_retail')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @include('marketplace.assortiment._floor', ['floor' => null])
                    </div>

                    <div class="form-group" style="margin:0">
                        <label class="form-label">{{ __('cabinet.price_partner') }}</label>
                        <input type="number" name="price_wholesale" class="form-input @error('price_wholesale') is-invalid @enderror"
                               value="{{ old('price_wholesale') }}" placeholder="0" min="1" step="1">
                        @error('price_wholesale')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-top:1px solid var(--line)">
                        <div>
                            <div style="font-size:13px;font-weight:500;color:var(--ink)">{{ __('cabinet.available') }}</div>
                            <div style="font-size:11px;color:var(--muted)">{{ __('cabinet.available_hint') }}</div>
                        </div>
                        <label style="position:relative;display:inline-block;width:42px;height:24px;cursor:pointer">
                            <input type="checkbox" name="is_available" value="1" checked style="opacity:0;width:0;height:0">
                            <span style="position:absolute;inset:0;background:var(--blue);border-radius:24px;transition:.2s"></span>
                            <span style="position:absolute;height:18px;width:18px;left:3px;bottom:3px;background:#fff;border-radius:50%;transition:.2s"></span>
                        </label>
                    </div>

                    <div class="form-group" style="margin:0">
                        <label class="form-label">{{ __('cabinet.quantity') }}</label>
                        <input type="number" name="quantity" class="form-input"
                               value="{{ old('quantity') }}" placeholder="{{ __('cabinet.quantity_ph') }}" min="0">
                    </div>

                    <button type="submit" class="btn btn-primary" style="width:100%">
                        {{ __('cabinet.add_to_assortment') }}
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>

@if(!$company->trial_started_at)
@php
    $subPrice = number_format(config('subscription.monthly_price'), 0, '.', ' ');
    $subDays  = config('subscription.trial_days');
@endphp
{{-- First product = start of the subscription trial: show the short terms before saving. --}}
<dialog id="sub-modal" class="sub-modal" aria-labelledby="sub-modal-title">
    <form method="dialog" class="sub-modal-box">
        <div class="sub-modal-badge">{{ $subDays }} / {{ $subPrice }}</div>
        <h2 id="sub-modal-title" class="sub-modal-title">{{ __('subscription.modal_title') }}</h2>
        <p class="sub-modal-lead">{{ __('subscription.modal_lead') }}</p>
        <ul class="sub-modal-list">
            <li>{{ __('subscription.point_trial', ['days' => $subDays]) }}</li>
            <li>{{ __('subscription.point_price', ['price' => $subPrice]) }}</li>
            <li>{{ __('subscription.point_pay') }}</li>
            <li>{{ __('subscription.point_expired') }}</li>
            <li>{{ __('subscription.point_terms') }}</li>
        </ul>
        @if(\App\Models\PartnerTerm::current())
        <a href="{{ route('partners.terms') }}" target="_blank" class="sub-modal-link">{{ __('subscription.read_terms') }} ↗</a>
        @endif
        <label class="sub-modal-check">
            <input type="checkbox" id="sub-accept"> {{ __('subscription.accept') }}
        </label>
        <div class="sub-modal-actions">
            <button value="cancel" class="btn btn-secondary">{{ __('subscription.cancel') }}</button>
            <button type="button" id="sub-continue" class="btn btn-primary" disabled>{{ __('subscription.continue') }}</button>
        </div>
    </form>
</dialog>
<style>
    .sub-hint { font-size: 13px; color: var(--blue-deep, #0040B8); background: var(--bg-blue, #EAF2FD); border-radius: 10px; padding: 10px 12px; }
    .sub-modal { border: 0; padding: 0; border-radius: 16px; width: min(480px, calc(100vw - 32px)); box-shadow: 0 16px 40px rgba(0,40,120,.18); }
    .sub-modal::backdrop { background: rgba(10,27,61,.45); }
    .sub-modal-box { padding: 28px; display: flex; flex-direction: column; gap: 12px; }
    .sub-modal-badge { align-self: flex-start; font: 600 11px 'JetBrains Mono', monospace; letter-spacing: .08em; color: var(--blue, #0066FF); background: var(--bg-blue, #EAF2FD); padding: 4px 10px; border-radius: 9999px; }
    .sub-modal-title { font-family: 'Manrope', sans-serif; font-size: 20px; letter-spacing: -.02em; color: var(--ink, #0A1B3D); margin: 0; }
    .sub-modal-lead { margin: 0; color: var(--ink-soft, #2C3E5C); }
    .sub-modal-list { margin: 0; padding-left: 18px; display: grid; gap: 6px; color: var(--ink, #0A1B3D); font-size: 14px; }
    .sub-modal-link { font-size: 13px; color: var(--blue, #0066FF); }
    .sub-modal-check { display: flex; gap: 8px; align-items: center; font-weight: 600; margin-top: 4px; cursor: pointer; }
    .sub-modal-actions { display: flex; justify-content: flex-end; gap: 8px; margin-top: 8px; }
</style>
<script>
(function () {
    var form = document.getElementById('add-form');
    var modal = document.getElementById('sub-modal');
    var accepted = document.getElementById('subscription_accepted');
    var check = document.getElementById('sub-accept');
    var go = document.getElementById('sub-continue');
    check.addEventListener('change', function () { go.disabled = !check.checked; });
    form.addEventListener('submit', function (e) {
        if (accepted.value !== '1' && form.checkValidity()) { e.preventDefault(); modal.showModal(); }
    });
    go.addEventListener('click', function () {
        accepted.value = '1';
        modal.close();
        form.requestSubmit ? form.requestSubmit() : form.submit();
    });
})();
</script>
@endif

<script>
function selectProduct(radio, name, model) {
    document.getElementById('selected_product_id').value = radio.value;
    document.getElementById('selected-label').innerHTML =
        '<div style="font-weight:600;color:var(--ink);font-size:15px">' + name + '</div>' +
        '<div style="font-family:\'JetBrains Mono\',monospace;font-size:11px;color:var(--muted);margin-top:3px">' + model + '</div>';

    renderVariantFields(JSON.parse(radio.dataset.variantParams || '[]'));
    showPriceFloor(JSON.parse(radio.dataset.floor || 'null'));
}

function renderVariantFields(params) {
    const container = document.getElementById('variant-fields');
    container.innerHTML = '';

    params.forEach(function (param) {
        const wrap = document.createElement('div');
        wrap.className = 'form-group';
        wrap.style.margin = '0';

        const label = document.createElement('label');
        label.className = 'form-label';
        label.textContent = param.name;
        wrap.appendChild(label);

        const select = document.createElement('select');
        select.name = 'variant_values[' + param.id + ']';
        select.className = 'form-input';
        select.required = true;

        const empty = document.createElement('option');
        empty.value = '';
        empty.textContent = @json(__('cabinet.choose'));
        select.appendChild(empty);

        param.values.forEach(function (value) {
            const opt = document.createElement('option');
            opt.value = value.id;
            opt.textContent = value.name;
            select.appendChild(opt);
        });

        wrap.appendChild(select);
        container.appendChild(wrap);
    });
}

// After a failed save, keep the product the dealer had picked.
(function () {
    const id = document.getElementById('selected_product_id').value;
    const radio = id && document.querySelector('input[type="radio"][name="product_id"][value="' + CSS.escape(id) + '"]');
    if (radio) { radio.checked = true; radio.dispatchEvent(new Event('change')); }
})();
</script>

@endsection
