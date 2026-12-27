@extends('layouts.marketplace')
@section('title', "Kompaniyani ro'yxatdan o'tkazish")
@section('breadcrumb', "Ro'yxatdan o'tish")

@section('content')

<div class="page-header">
    <div>
        <div class="page-title">Kompaniyani ro'yxatdan o'tkazish</div>
        <div class="page-subtitle">Ma'lumotlarni to'ldiring — Admin tekshirib, tasdiq beradi</div>
    </div>
</div>

@if($company?->admin_note)
<div class="alert alert-danger"><span><strong>Rad etish sababi:</strong> {{ $company->admin_note }}</span></div>
@endif

{{-- Progress steps --}}
<div style="display:flex;align-items:center;gap:0;margin-bottom:28px">
    @foreach([
        ['num' => '✓', 'label' => 'Ro\'yxatdan o\'tish', 'state' => 'done'],
        ['num' => '2',  'label' => 'Kompaniya ma\'lumotlari', 'state' => 'active'],
        ['num' => '3',  'label' => 'Admin tasdiq',  'state' => 'wait'],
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
        <div class="card-header"><div class="card-title">Shaxsiy ma'lumotlar</div></div>
        <div class="flex flex-col gap-4 p-5">
            <div class="form-group">
                <label class="form-label" for="f-first_name">Ism <span class="text-red">*</span></label>
                <input type="text" id="f-first_name" name="first_name" class="form-input {{ $errors->has('first_name') ? 'is-invalid' : '' }}"
                       value="{{ old('first_name', $user->name) }}" placeholder="" required>
                @error('first_name')<div class="invalid-feedback block">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="f-last_name">Familiya <span class="text-red">*</span></label>
                <input type="text" id="f-last_name" name="last_name" class="form-input {{ $errors->has('last_name') ? 'is-invalid' : '' }}"
                       value="{{ old('last_name', $user->last_name) }}" placeholder="" required>
                @error('last_name')<div class="invalid-feedback block">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="f-mobile">Mobil raqamingiz <span class="text-red">*</span></label>
                <input type="tel" id="f-mobile" name="mobile" class="form-input {{ $errors->has('mobile') ? 'is-invalid' : '' }}"
                       value="{{ old('mobile', $user->phone) }}" placeholder="+998 90 123 45 67" required>
                @error('mobile')<div class="invalid-feedback block">{{ $message }}</div>@enderror
                <div class="form-hint">Telegram orqali xabar olish uchun ham shu raqam ishlatiladi</div>
            </div>

        </div>
    </div>
    @endif

    <div class="card" style="margin-bottom:16px">
        <div class="card-header"><div class="card-title">Kompaniya ma'lumotlari</div></div>
        <div style="padding:20px;display:flex;flex-direction:column;gap:16px">

            <div class="form-group">
                <label class="form-label" for="f-inn">INN (Soliq raqami) <span class="text-red">*</span></label>
                <div class="flex gap-2">
                    <input type="text" id="f-inn" name="inn" inputmode="numeric" maxlength="20" required
                           class="form-input flex-1 font-mono {{ $errors->has('inn') ? 'is-invalid' : '' }}"
                           value="{{ old('inn', $company?->inn) }}" placeholder="123456789">
                    @if($canLookup)
                    <button type="button" id="inn-lookup" class="btn btn-secondary">Ma'lumotni olish</button>
                    @endif
                </div>
                @error('inn')<div class="invalid-feedback block">{{ $message }}</div>@enderror
                <div class="form-hint" id="inn-status" aria-live="polite">
                    {{ $canLookup ? "INN kiriting — kompaniya ma'lumotlari avtomatik to'ldiriladi, keyin tahrirlashingiz mumkin" : 'Admin shu raqam orqali kompaniyangizni tekshiradi' }}
                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="f-name">Kompaniyaning rasmiy nomi <span class="text-red">*</span></label>
                <input type="text" id="f-name" name="name" class="form-input {{ $errors->has('name') ? 'is-invalid' : '' }}"
                       value="{{ old('name', $company?->name) }}" placeholder="&quot;TECH TRADE&quot; MCHJ" required>
                @error('name')<div class="invalid-feedback block">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="f-brand">Brend nomi <span class="text-red">*</span></label>
                <input type="text" id="f-brand" name="brand" class="form-input {{ $errors->has('brand') ? 'is-invalid' : '' }}"
                       value="{{ old('brand', $company?->brand) }}" placeholder="Masalan: TechTrade" required>
                @error('brand')<div class="invalid-feedback block">{{ $message }}</div>@enderror
                <div class="form-hint">Xaridorlar saytda shu nomni ko&#039;radi</div>
            </div>

            <div class="form-group">
                <label class="form-label" for="f-legal_form">Huquqiy shakl</label>
                <input type="text" id="f-legal_form" name="legal_form" class="form-input {{ $errors->has('legal_form') ? 'is-invalid' : '' }}"
                       value="{{ old('legal_form', $company?->legal_form) }}" placeholder="MCHJ, YaTT, AJ…">
                @error('legal_form')<div class="invalid-feedback block">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="f-address">Manzil</label>
                <input type="text" id="f-address" name="address" class="form-input {{ $errors->has('address') ? 'is-invalid' : '' }}"
                       value="{{ old('address', $address?->description) }}" placeholder="Ko&#039;cha, uy">
                @error('address')<div class="invalid-feedback block">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="f-phone">Kompaniya telefoni <span class="text-red">*</span></label>
                <input type="tel" id="f-phone" name="phone" class="form-input {{ $errors->has('phone') ? 'is-invalid' : '' }}"
                       value="{{ old('phone', $company?->phone ?? $user->phone) }}" placeholder="+998 90 123 45 67" required>
                @error('phone')<div class="invalid-feedback block">{{ $message }}</div>@enderror
            </div>

            <div class="form-group">
                <label class="form-label" for="f-vat_claimed">QQS holati</label>
                <select id="f-vat_claimed" name="vat_claimed" class="form-input">
                    <option value="">— Tanlang —</option>
                    <option value="payer" @selected(old('vat_claimed', $company?->vat_claimed) === 'payer')>QQS to'lovchi</option>
                    <option value="non_payer" @selected(old('vat_claimed', $company?->vat_claimed) === 'non_payer')>QQS to'lovchi emas</option>
                </select>
                @error('vat_claimed')<div class="invalid-feedback block">{{ $message }}</div>@enderror
                <div class="form-hint">QQS holatini admin tasdiqlaydi. Shu paytgacha narxlar QQSsiz ko'rsatiladi</div>
            </div>

        </div>
    </div>

    <div class="card" style="margin-bottom:16px">
        <div class="card-header"><div class="card-title">Faoliyat turi</div></div>
        <div style="padding:16px;display:flex;flex-direction:column;gap:10px">
            @error('types')<div class="invalid-feedback" style="display:block;margin-bottom:8px">{{ $message }}</div>@enderror

            @foreach([
                ['value' => 'retail',  'label' => 'Chakana savdo (Retail)',   'desc' => "Do'kon, showroom, online-savdo"],
                ['value' => 'partner', 'label' => 'Hamkorlik (Partner)',       'desc' => 'Integratsiya, ERP/POS yechimlari'],
                ['value' => 'service', 'label' => 'Servis markazi (Service)',  'desc' => "Ta'mirlash, texnik xizmat"],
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
        <div class="card-header"><div class="card-title">Joylashuv</div></div>
        <div style="padding:20px;display:flex;flex-direction:column;gap:16px">

            @php $countryCount = $countries->count(); @endphp

            {{-- Country (hidden if only one) --}}
            @if($countryCount > 1)
            <div class="form-group">
                <label class="form-label">Davlat <span style="color:var(--red)">*</span></label>
                <select id="sel-country" class="form-input" onchange="filterRegions(this.value)">
                    <option value="">— Tanlang —</option>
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
                <label class="form-label">Viloyat <span style="color:var(--red)">*</span></label>
                <select id="sel-region" class="form-input" onchange="filterCities(this.value)" disabled>
                    <option value="">— Avval davlat tanlang —</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">Shahar / Tuman <span style="color:var(--red)">*</span></label>
                <select id="sel-city" name="city_id" class="form-input {{ $errors->has('city_id') ? 'is-invalid' : '' }}" disabled>
                    <option value="">— Avval viloyat tanlang —</option>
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
                    <a href="{{ route('partners.terms') }}" target="_blank" rel="noopener">Hamkorlik shartlari</a> (v{{ $terms->version }}) bilan tanishdim va qabul qilaman:
                    faqat rasmiy Xprinter mahsulotlari, minimal narxga rioya qilish, to'g'ri narx va qoldiq ma'lumotlari.
                </span>
            </label>
            @error('terms')<div class="invalid-feedback" style="display:block;margin-top:8px">{{ $message }}</div>@enderror
        </div>
    </div>
    @endif

    <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;height:46px;font-size:14px">
        Yuborish — tasdiq kutish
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
    ]);
@endphp
<script>
var allRegions = @json($allRegionsData);

var allCities = @json($allCitiesData);

var oldCity   = @json($selectedCity?->id);
var oldRegion = @json($selectedCity?->region_id);

function filterRegions(countryId) {
    var sel = document.getElementById('sel-region');
    sel.innerHTML = '<option value="">— Tanlang —</option>';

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
    sel.innerHTML = '<option value="">— Tanlang —</option>';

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
            if (force) status.textContent = "INN 9 ta (YaTT uchun JShShIR 14 ta) raqamdan iborat bo'lishi kerak";
            return;
        }
        if (!force && value === last) return;
        last = value;
        btn.disabled = true;
        status.textContent = 'Qidirilmoqda…';

        fetch(@json(route('marketplace.onboarding.company-info')) + '?inn=' + value, {headers: {Accept: 'application/json'}})
            .then(function (r) { return r.ok ? r.json() : {status: 'unavailable'}; })
            .catch(function () { return {status: 'unavailable'}; })
            .then(function (d) {
                btn.disabled = false;
                if (inn.value.replace(/\s/g, '') !== value) return;
                if (d.status !== 'found') {
                    status.textContent = d.status === 'not_found'
                        ? "Bu INN bo'yicha kompaniya topilmadi. Raqamni tekshiring yoki ma'lumotlarni qo'lda kiriting"
                        : "Hozir ma'lumot olib bo'lmadi. Maydonlarni qo'lda to'ldiring";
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
                status.textContent = '✓ ' + d.name + (d.director ? ' · Rahbar: ' + d.director : '') + " — ma'lumotlarni tekshiring";
            });
    }

    btn.addEventListener('click', function () { lookup(true); });
    inn.addEventListener('input', function () { lookup(false); });
})();
</script>
@endif

@endsection
