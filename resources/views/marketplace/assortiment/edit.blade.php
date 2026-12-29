@extends('layouts.marketplace')
@section('title', __('cabinet.edit_price'))
@section('breadcrumb', __('cabinet.assortment'))

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">{{ $companyProduct->product->translation?->name ?? $companyProduct->product->model_number }}</h1>
        <div class="page-subtitle">{{ __('cabinet.edit_price_sub') }}</div>
    </div>
    <a href="{{ route('marketplace.assortiment.index') }}" class="btn btn-secondary">
        <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
        {{ __('cabinet.back') }}
    </a>
</div>

@php
    $retail    = $companyProduct->prices->firstWhere('type', 'retail');
    $wholesale = $companyProduct->prices->firstWhere('type', 'wholesale');
    $variantParams = $companyProduct->product->category->parameters->filter(fn($p) => $p->pivot->is_variant);
    $currentValues = $companyProduct->variantValues->keyBy('parameter_id');
    $currentTags = $companyProduct->variantValues->pluck('parameter_value_id')->all();
@endphp

<div>
    <form method="POST" action="{{ route('marketplace.assortiment.update', $companyProduct) }}"
          style="display:flex;flex-direction:column;gap:16px">
        @csrf @method('PUT')

        <div class="card" style="padding:20px;display:flex;flex-direction:column;gap:16px">

            @foreach($variantParams->where('is_tag', true) as $param)
            @php $ticked = array_map('strval', old() ? (array) old("variant_values.{$param->id}", []) : $currentTags); @endphp
            <fieldset class="m-0 border-0 p-0">
                <legend class="form-label p-0">{{ ($param->translations->firstWhere('lang', app()->getLocale()) ?? $param->translations->first())?->name }}</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach($param->values as $value)
                    <label class="flex cursor-pointer items-center gap-2 rounded-full border border-line px-3.5 py-2 text-sm text-ink has-checked:border-blue has-checked:bg-bg-blue">
                        <input type="checkbox" name="variant_values[{{ $param->id }}][]" value="{{ $value->id }}" class="size-4 accent-blue" @checked(in_array((string) $value->id, $ticked, true))>
                        {{ ($value->translations->firstWhere('lang', app()->getLocale()) ?? $value->translations->first())?->name ?? "#{$value->id}" }}
                    </label>
                    @endforeach
                </div>
                @error("variant_values.{$param->id}")<div class="invalid-feedback block!">{{ $message }}</div>@enderror
            </fieldset>
            @endforeach

            @foreach($variantParams->where('is_tag', false) as $param)
            @php $selectedValueId = old("variant_values.{$param->id}", $currentValues->get($param->id)?->parameter_value_id); @endphp
            <div class="form-group" style="margin:0">
                <label class="form-label" for="f-variant_values-{{ $param->id }}">{{ ($param->translations->firstWhere('lang', app()->getLocale()) ?? $param->translations->first())?->name ?? __('cabinet.parameter', ['id' => $param->id]) }}</label>
                <select id="f-variant_values-{{ $param->id }}" name="variant_values[{{ $param->id }}]" class="form-input @error("variant_values.{$param->id}") is-invalid @enderror" required>
                    <option value="">{{ __('cabinet.choose') }}</option>
                    @php [$mine, $rest] = $param->values->partition(fn ($v) => $companyProduct->product->parameterValues->contains('id', $v->id)); @endphp
                    @foreach(array_filter(['cabinet.values_own' => $mine, 'cabinet.values_other' => $rest], fn ($group) => $group->isNotEmpty()) as $title => $group)
                    @if($mine->isNotEmpty())<optgroup label="{{ __($title) }}">@endif
                    @foreach($group as $value)
                    <option value="{{ $value->id }}" {{ (string) $selectedValueId === (string) $value->id ? 'selected' : '' }}>
                        {{ ($value->translations->firstWhere('lang', app()->getLocale()) ?? $value->translations->first())?->name ?? "#{$value->id}" }}
                    </option>
                    @endforeach
                    @if($mine->isNotEmpty())</optgroup>@endif
                    @endforeach
                </select>
                @error("variant_values.{$param->id}")<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            @endforeach

            <div class="form-group" style="margin:0">
                <label class="form-label" for="f-currency">{{ __('cabinet.currency') }}</label>
                <select id="f-currency" name="currency" class="form-input">
                    <option value="uzs" {{ old('currency', $retail?->currency ?? 'uzs') === 'uzs' ? 'selected' : '' }}>{{ __('cabinet.uzs') }}</option>
                    <option value="usd" {{ old('currency', $retail?->currency) === 'usd' ? 'selected' : '' }}>{{ __('cabinet.usd') }}</option>
                </select>
            </div>

            <div class="form-group" style="margin:0">
                <label class="form-label" for="f-price_retail">{{ __('cabinet.price_retail') }}</label>
                <input id="f-price_retail" type="number" name="price_retail" class="no-arrows form-input @error('price_retail') is-invalid @enderror"
                       value="{{ old('price_retail', $retail?->value) }}" min="1" step="1">
                @error('price_retail')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @include('marketplace.assortiment._floor', ['floor' => \App\Services\Pricing::floors($companyProduct->product, $companyProduct->company->vat_status, $companyProduct->company->rate)])
            </div>

            <div class="form-group" style="margin:0">
                <label class="form-label" for="f-price_wholesale">{{ __('cabinet.price_partner') }}</label>
                <input id="f-price_wholesale" type="number" name="price_wholesale" class="no-arrows form-input @error('price_wholesale') is-invalid @enderror"
                       value="{{ old('price_wholesale', $wholesale?->value) }}" min="1" step="1">
                @error('price_wholesale')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>

            @include('marketplace.assortiment._unit-prices', ['units' => $companyProduct->product->units, 'saved' => $companyProduct->unitPrices])

            <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 0;border-top:1px solid var(--line)">
                <div>
                    <div style="font-size:13px;font-weight:500;color:var(--ink)">{{ __('cabinet.available') }}</div>
                    <div style="font-size:11px;color:var(--muted)">{{ __('cabinet.available_hint') }}</div>
                </div>
                <label style="cursor:pointer;display:flex;align-items:center;gap:8px">
                    <input type="checkbox" name="is_available" value="1"
                           {{ old('is_available', $companyProduct->is_available) ? 'checked' : '' }}>
                    <span style="font-size:13px;color:var(--ink-soft)">{{ __('cabinet.available_yes') }}</span>
                </label>
            </div>

            <div class="form-group" style="margin:0">
                <label class="form-label" for="f-quantity">{{ __('cabinet.quantity') }}</label>
                <input id="f-quantity" type="number" name="quantity" class="form-input"
                       value="{{ old('quantity', $companyProduct->quantity) }}" min="0">
            </div>
        </div>

        <div style="display:flex;gap:12px">
            <button type="submit" class="btn btn-primary">{{ __('cabinet.save') }}</button>
            <a href="{{ route('marketplace.assortiment.index') }}" class="btn btn-secondary">{{ __('cabinet.cancel') }}</a>
        </div>
    </form>
</div>

@endsection
