@extends('layouts.marketplace')
@section('title', __('cabinet.register_company'))
@section('breadcrumb', __('cabinet.step_register'))

@section('content')

<div class="page-header">
    <div>
        <div class="page-title">{{ __('cabinet.register_company') }}</div>
        <div class="page-subtitle">{{ __('cabinet.onboarding_sub') }}</div>
    </div>
</div>

@if($company?->admin_note)
<div class="alert alert-danger"><span><strong>{{ __('cabinet.reject_reason') }}</strong> {{ $company->admin_note }}</span></div>
@endif

{{-- Progress steps --}}
<div style="display:flex;align-items:center;gap:0;margin-bottom:28px">
    @foreach([
        ['num' => '✓', 'label' => __('cabinet.step_register'), 'state' => 'done'],
        ['num' => '2',  'label' => __('cabinet.company_data'), 'state' => 'active'],
        ['num' => '3',  'label' => __('cabinet.step_approve'),  'state' => 'wait'],
    ] as $i => $step)
    @if($i > 0)
    <div style="flex:1;height:2px;background:{{ $step['state'] !== 'wait' ? 'var(--blue)' : 'var(--line)' }}"></div>
    @endif
    <div style="display:flex;flex-direction:column;align-items:center;gap:6px">
        <div style="width:30px;height:30px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-family:'JetBrains Mono',monospace;font-size:12px;font-weight:600;
            {{ $step['state'] === 'done'   ? 'background:var(--green);color:#fff' : '' }}
            {{ $step['state'] === 'active' ? 'background:var(--blue);color:#fff' : '' }}
            {{ $step['state'] === 'wait'   ? 'background:var(--line);color:var(--muted)' : '' }}">
            {{ $step['num'] }}
        </div>
        <div style="font-size:10px;font-family:'JetBrains Mono',monospace;letter-spacing:0.05em;color:var(--muted);text-align:center;white-space:nowrap">
            {{ $step['label'] }}
        </div>
    </div>
    @endforeach
</div>

<form method="POST" action="{{ route('marketplace.onboarding.store') }}">
    @csrf

    @if($askPersonal)
    <div class="card mb-4">
        <div class="card-header"><div class="card-title">{{ __('cabinet.personal_data') }}</div></div>
        <div class="flex flex-col gap-4 p-5">
            <div class="form-group">
                <label class="form-label" for="f-first_name">{{ __('cabinet.first_name') }} <span class="text-red">*</span></label>
                <input type="text" id="f-first_name" name="first_name" class="form-input {{ $errors->has('first_name') ? 'is-invalid' : '' }}"
                       value="{{ old('first_name', $user->name) }}" placeholder="" required>
                @error('first_name')<div class="invalid-feedback block">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="f-last_name">{{ __('cabinet.last_name') }} <span class="text-red">*</span></label>
                <input type="text" id="f-last_name" name="last_name" class="form-input {{ $errors->has('last_name') ? 'is-invalid' : '' }}"
                       value="{{ old('last_name', $user->last_name) }}" placeholder="" required>
                @error('last_name')<div class="invalid-feedback block">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="f-mobile">{{ __('cabinet.your_mobile') }} <span class="text-red">*</span></label>
                <input type="tel" id="f-mobile" name="mobile" class="form-input {{ $errors->has('mobile') ? 'is-invalid' : '' }}"
                       value="{{ old('mobile', $user->phone) }}" placeholder="+998 90 123 45 67" required>
                @error('mobile')<div class="invalid-feedback block">{{ $message }}</div>@enderror
                <div class="form-hint">{{ __('cabinet.mobile_hint') }}</div>
            </div>

        </div>
    </div>
    @endif

    <div class="card" style="margin-bottom:16px">
        <div class="card-header"><div class="card-title">{{ __('cabinet.company_data') }}</div></div>
        <div style="padding:20px;display:flex;flex-direction:column;gap:16px">

            <div class="form-group">
                <label class="form-label" for="f-inn">{{ __('cabinet.inn_label') }} <span class="text-red">*</span></label>
                <div class="flex gap-2">
                    <input type="text" id="f-inn" name="inn" inputmode="numeric" maxlength="20" required
                           class="form-input flex-1 font-mono {{ $errors->has('inn') ? 'is-invalid' : '' }}"
                           value="{{ old('inn', $company?->inn) }}" placeholder="123456789">
                    @if($canLookup)
                    <button type="button" id="inn-lookup" class="btn btn-secondary">{{ __('cabinet.inn_fetch') }}</button>
                    @endif
                </div>
                @error('inn')<div class="invalid-feedback block">{{ $message }}</div>@enderror
                <div class="form-hint" id="inn-status" aria-live="polite">
                    {{ $canLookup ? __('cabinet.inn_hint_auto') : __('cabinet.inn_hint') }}
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="f-name">{{ __('cabinet.company_official') }} <span class="text-red">*</span></label>
                <input type="text" id="f-name" name="name" class="form-input {{ $errors->has('name') ? 'is-invalid' : '' }}"
                       value="{{ old('name', $company?->name) }}" placeholder="&quot;TECH TRADE&quot; MCHJ" required>
                @error('name')<div class="invalid-feedback block">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="f-brand">{{ __('cabinet.brand') }} <span class="text-red">*</span></label>
                <input type="text" id="f-brand" name="brand" class="form-input {{ $errors->has('brand') ? 'is-invalid' : '' }}"
                       value="{{ old('brand', $company?->brand) }}" placeholder="{{ __('cabinet.brand_example') }}" required>
                @error('brand')<div class="invalid-feedback block">{{ $message }}</div>@enderror
                <div class="form-hint">{{ __('cabinet.brand_hint') }}</div>
            </div>

            <div class="form-group">
                <label class="form-label" for="f-legal_form">{{ __('cabinet.legal_form2') }}</label>
                <input type="text" id="f-legal_form" name="legal_form" class="form-input {{ $errors->has('legal_form') ? 'is-invalid' : '' }}"
                       value="{{ old('legal_form', $company?->legal_form) }}" placeholder="{{ __('cabinet.legal_form_ph') }}">
                @error('legal_form')<div class="invalid-feedback block">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="f-address">{{ __('cabinet.address') }}</label>
                <input type="text" id="f-address" name="address" class="form-input {{ $errors->has('address') ? 'is-invalid' : '' }}"
                       value="{{ old('address', $address?->description) }}" placeholder="{{ __('cabinet.street') }}">
                @error('address')<div class="invalid-feedback block">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="f-phone">{{ __('cabinet.company_phone') }} <span class="text-red">*</span></label>
                <input type="tel" id="f-phone" name="phone" class="form-input {{ $errors->has('phone') ? 'is-invalid' : '' }}"
                       value="{{ old('phone', $company?->phone ?? $user->phone) }}" placeholder="+998 90 123 45 67" required>
                @error('phone')<div class="invalid-feedback block">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="f-vat_claimed">{{ __('cabinet.vat_status2') }}</label>
                <select id="f-vat_claimed" name="vat_claimed" class="form-input">
                    <option value="">{{ __('cabinet.choose') }}</option>
                    <option value="payer" @selected(old('vat_claimed', $company?->vat_claimed) === 'payer')>{{ __('cabinet.vat_payer2') }}</option>
                    <option value="non_payer" @selected(old('vat_claimed', $company?->vat_claimed) === 'non_payer')>{{ __('cabinet.vat_non_payer2') }}</option>
                </select>
                @error('vat_claimed')<div class="invalid-feedback block">{{ $message }}</div>@enderror
                <div class="form-hint">{{ __('cabinet.vat_hint') }}</div>
            </div>

        </div>
    </div>

    <div class="card" style="margin-bottom:16px">
        <div class="card-header"><div class="card-title">{{ __('cabinet.activity') }}</div></div>
        <div style="padding:16px;display:flex;flex-direction:column;gap:10px">
            @error('types')<div class="invalid-feedback" style="display:block;margin-bottom:8px">{{ $message }}</div>@enderror

            @foreach([
                ['value' => 'retail',  'label' => __('cabinet.type_retail'),   'desc' => __('cabinet.type_retail_text')],
                ['value' => 'partner', 'label' => __('cabinet.type_partner'),       'desc' => __('cabinet.type_partner_text')],
                ['value' => 'service', 'label' => __('cabinet.type_service'),  'desc' => __('cabinet.type_service_text')],
            ] as $type)
            @php $checked = in_array($type['value'], old('types', $company?->types ?? [])); @endphp
            <label style="display:flex;align-items:center;gap:12px;padding:12px 14px;border:1.5px solid {{ $checked ? 'var(--blue)' : 'var(--line)' }};border-radius:12px;cursor:pointer;transition:all .15s;background:{{ $checked ? 'var(--bg-blue)' : 'var(--surface)' }}">
                <input type="checkbox" name="types[]" value="{{ $type['value'] }}"
                       {{ $checked ? 'checked' : '' }}
                       style="width:16px;height:16px;accent-color:var(--blue);flex-shrink:0"
                       onchange="this.closest('label').style.borderColor=this.checked?'var(--blue)':'var(--line)';this.closest('label').style.background=this.checked?'var(--bg-blue)':'var(--surface)'">
                <div>
                    <div style="font-size:13px;font-weight:600;color:var(--ink)">{{ $type['label'] }}</div>
                    <div style="font-size:12px;color:var(--muted)">{{ $type['desc'] }}</div>
                </div>
            </label>
            @endforeach
        </div>
    </div>

    {{-- Location --}}
    <div class="card" style="margin-bottom:20px">
        <div class="card-header"><div class="card-title">{{ __('cabinet.location') }}</div></div>
        <div style="padding:20px;display:flex;flex-direction:column;gap:16px">

            @php $countryCount = $countries->count(); @endphp

            {{-- Country (hidden if only one) --}}
            @if($countryCount > 1)
            <div class="form-group">
                <label class="form-label">{{ __('cabinet.country') }} <span style="color:var(--red)">*</span></label>
                <select id="sel-country" class="form-input" onchange="filterRegions(this.value)">
                    <option value="">{{ __('cabinet.choose') }}</option>
                    @foreach($countries as $country)
                    <option value="{{ $country->id }}" {{ old('country_id') == $country->id ? 'selected' : '' }}>
                        {{ $country->translation?->name ?? $country->code }}
                    </option>
                    @endforeach
                </select>
            </div>
            @else
            <input type="hidden" id="sel-country" value="{{ $countries->first()?->id }}">
            @endif

            <div class="form-group">
                <label class="form-label">{{ __('cabinet.region') }} <span style="color:var(--red)">*</span></label>
                <select id="sel-region" class="form-input" onchange="filterCities(this.value)" disabled>
                    <option value="">{{ __('cabinet.country_first') }}</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">{{ __('cabinet.city') }} <span style="color:var(--red)">*</span></label>
                <select id="sel-city" name="city_id" class="form-input {{ $errors->has('city_id') ? 'is-invalid' : '' }}" disabled>
                    <option value="">{{ __('cabinet.region_first') }}</option>
                </select>
                @error('city_id')<div class="invalid-feedback" style="display:block">{{ $message }}</div>@enderror
            </div>

        </div>
    </div>

    @if($terms)
    <div class="card" style="margin-bottom:20px">
        <div style="padding:16px 20px">
            <label style="display:flex;align-items:flex-start;gap:10px;cursor:pointer;font-size:13px;color:var(--ink-soft)">
                <input type="checkbox" name="terms" value="1" @checked(old('terms')) style="width:16px;height:16px;accent-color:var(--blue);margin-top:2px;flex-shrink:0">
                <span>
                    {{ __('cabinet.terms_check', ['v' => $terms->version]) }}
                    <a href="{{ route('partners.terms') }}" target="_blank" rel="noopener">{{ __('cabinet.terms_read') }} ↗</a>
                </span>
            </label>
            @error('terms')<div class="invalid-feedback" style="display:block;margin-top:8px">{{ $message }}</div>@enderror
        </div>
    </div>
    @endif

    <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;height:46px;font-size:14px">
        {{ __('cabinet.submit_wait') }}
    </button>
</form>

@php
    $selectedCity = $cities->firstWhere('id', (int) old('city_id', $address?->city_id));
    $allRegionsData = $regions->map(fn($r) => [
        'id'         => $r->id,
        'country_id' => $r->country_id,
        'name'       => $r->translation?->name ?? $r->translations->first()?->name ?? $r->id,
    ]);
    $allCitiesData = $cities->map(fn($c) => [
        'id'        => $c->id,
        'region_id' => $c->region_id,
        'name'      => $c->translation?->name ?? $c->translations->first()?->name ?? $c->id,
    ])->sortBy('name')->values();
@endphp
<script>
var allRegions = @json($allRegionsData);

var allCities = @json($allCitiesData);

var oldCity   = @json($selectedCity?->id);
var oldRegion = @json($selectedCity?->region_id);

function filterRegions(countryId) {
    var sel = document.getElementById('sel-region');
    sel.innerHTML = '<option value="">' + @json(__('cabinet.choose')) + '</option>';

    var filtered = allRegions.filter(function(r) { return r.country_id == countryId; });
    filtered.forEach(function(r) {
        var opt = document.createElement('option');
        opt.value = r.id;
        opt.textContent = r.name;
        if (r.id == oldRegion) opt.selected = true;
        sel.appendChild(opt);
    });

    sel.disabled = filtered.length === 0;
    filterCities(sel.value);
}

function filterCities(regionId) {
    var sel = document.getElementById('sel-city');
    sel.innerHTML = '<option value="">' + @json(__('cabinet.choose')) + '</option>';

    var filtered = allCities.filter(function(c) { return c.region_id == regionId; });
    filtered.forEach(function(c) {
        var opt = document.createElement('option');
        opt.value = c.id;
        opt.textContent = c.name;
        if (c.id == oldCity) opt.selected = true;
        sel.appendChild(opt);
    });

    sel.disabled = filtered.length === 0;
}

// Auto-init on page load (for old() repopulation after validation error)
(function () {
    var countrySel = document.getElementById('sel-country');
    var initialCountry = countrySel.tagName === 'SELECT' ? countrySel.value : countrySel.value;

    if (!initialCountry) {
        // If only one country, auto-select it
        @if($countryCount === 1)
        initialCountry = '{{ $countries->first()?->id }}';
        @endif
    }

    if (initialCountry) {
        if (countrySel.tagName === 'SELECT') countrySel.value = initialCountry;
        filterRegions(initialCountry);
        if (oldRegion) {
            document.getElementById('sel-region').value = oldRegion;
            filterCities(oldRegion);
            if (oldCity) document.getElementById('sel-city').value = oldCity;
        }
    }
})();
</script>

@if($canLookup)
<script>
// Company details from hippo.uz by INN. Whatever the owner typed or changed is never overwritten.
(function () {
    var inn = document.getElementById('f-inn'), btn = document.getElementById('inn-lookup'),
        status = document.getElementById('inn-status'), last = null, filled = {};

    function put(id, value) {
        var el = document.getElementById(id);
        if (!el || !value || (el.value && el.value !== filled[id])) return;
        el.value = filled[id] = value;
    }

    function lookup(force) {
        var value = inn.value.replace(/\s/g, '');
        if (!/^(\d{9}|\d{14})$/.test(value)) {
            if (force) status.textContent = @json(__('cabinet.inn_bad'));
            return;
        }
        if (!force && value === last) return;
        last = value;
        btn.disabled = true;
        status.textContent = @json(__('cabinet.inn_searching'));

        fetch(@json(route('marketplace.onboarding.company-info')) + '?inn=' + value, {headers: {Accept: 'application/json'}})
            .then(function (r) { return r.ok ? r.json() : {status: 'unavailable'}; })
            .catch(function () { return {status: 'unavailable'}; })
            .then(function (d) {
                btn.disabled = false;
                if (inn.value.replace(/\s/g, '') !== value) return;
                if (d.status !== 'found') {
                    status.textContent = d.status === 'not_found'
                        ? @json(__('cabinet.inn_not_found'))
                        : @json(__('cabinet.inn_unavailable'));
                    return;
                }
                put('f-name', d.name);
                put('f-address', d.address);
                if (d.vat_payer !== null) put('f-vat_claimed', d.vat_payer ? 'payer' : 'non_payer');
                var region = document.getElementById('sel-region');
                if (d.region_id && !region.value && !region.disabled) {
                    region.value = d.region_id;
                    filterCities(d.region_id);
                }
                status.textContent = '✓ ' + d.name + (d.director ? ' · ' + @json(__('cabinet.inn_director')).replace(':name', d.director) : '') + ' — ' + @json(__('cabinet.inn_check'));
            });
    }

    btn.addEventListener('click', function () { lookup(true); });
    inn.addEventListener('input', function () { lookup(false); });
})();
</script>
@endif

@endsection
