@extends('layouts.admin')
@section('title', isset($parameter) ? 'Parametrni tahrirlash' : 'Yangi parametr')

@section('content')

<div class="page-header">
  <div>
    <h1 class="page-title">{{ isset($parameter) ? 'Parametrni tahrirlash' : 'Yangi parametr' }}</h1>
    <div class="page-subtitle">{{ isset($parameter) ? $parameter->translations->firstWhere('lang','uz')?->name : 'Yangi parametr qo\'shish' }}</div>
  </div>
  <a href="{{ route('admin.parameters.index') }}" class="btn btn-ghost">
    <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
    Orqaga
  </a>
</div>

<div class="card">
  <div style="padding:24px">
    <form method="POST" action="{{ isset($parameter) ? route('admin.parameters.update', $parameter) : route('admin.parameters.store') }}" enctype="multipart/form-data">
      @csrf
      @if(isset($parameter)) @method('PUT') @endif

      <div class="form-group" style="margin-bottom:20px">
        <label class="form-label" for="f-type">Turi</label>
        <select id="f-type" name="type" class="form-input">
          @php
            $currentType = old('type', ($parameter ?? null)?->type ?? 'string');
          @endphp
          <option value="string" {{ $currentType === 'string' ? 'selected' : '' }}>Matn (string)</option>
          <option value="integer" {{ $currentType === 'integer' ? 'selected' : '' }}>Son (integer)</option>
          <option value="boolean" {{ $currentType === 'boolean' ? 'selected' : '' }}>Ha/Yo'q (boolean)</option>
        </select>
      </div>

      <label class="mb-5 flex cursor-pointer items-start gap-2.5 text-sm text-ink">
        <input type="hidden" name="is_tag" value="0">
        <input type="checkbox" name="is_tag" value="1" class="mt-0.5 size-4 accent-blue" @checked(old('is_tag', ($parameter ?? null)?->is_tag))>
        <span>Teg (masalan, rang)<span class="mt-0.5 block text-xs text-muted">Diler bitta mahsulotda bir nechta qiymatni belgilaydi yoki bo'sh qoldiradi. Kategoriyada "diler tanlaydi" yoqilgan bo'lsa ishlaydi.</span></span>
      </label>

      <label class="mb-5 flex cursor-pointer items-start gap-2.5 text-sm text-ink">
        <input type="hidden" name="is_filter" value="0">
        <input type="checkbox" name="is_filter" value="1" class="mt-0.5 size-4 accent-blue" @checked(old('is_filter', ($parameter ?? null)?->is_filter))>
        <span>Katalogda filtr (masalan, ish sharoiti)<span class="mt-0.5 block text-xs text-muted">Har bir qiymat katalogda belgilanadigan filtr bo'lib chiqadi. Ha/Yo'q turidagi parametrlar doim filtrda.</span></span>
      </label>

      @php
        $split = ($parameter ?? null)?->filter_split;
        $mode = old('filter_mode', $split === null || $split === 'parts' ? $split : 'ranges');
      @endphp
      <div class="group mb-5 grid gap-4 sm:grid-cols-2">
        <div>
          <label class="form-label" for="f-filter_mode">Filtrda qiymatlar</label>
          <select id="f-filter_mode" name="filter_mode" class="form-input">
            <option value="">Har biri alohida</option>
            <option value="parts" @selected($mode === 'parts')>Ulanish turi bo'yicha (USB, LAN, Wi-Fi…)</option>
            <option value="ranges" @selected($mode === 'ranges')>Oraliqlar bo'yicha</option>
          </select>
          <p class="mt-1 mb-0 text-xs text-muted">«USB + LAN» ulanish turi bo'yicha ham USB, ham LAN ostida chiqadi. Sotuvchi tanlaydigan qiymatlar o'zgarmaydi.</p>
        </div>
        <div class="hidden group-has-[option[value=ranges]:checked]:block">
          <label class="form-label" for="f-filter_bounds">Oraliqlar qaysi sondan boshlanadi</label>
          <input id="f-filter_bounds" type="text" name="filter_bounds" class="form-input" placeholder="101, 200, 251, 300"
                 value="{{ old('filter_bounds', $split && $split !== 'parts' ? str_replace(',', ', ', $split) : '') }}">
          <p class="mt-1 mb-0 text-xs text-muted">101, 200 yozilsa: ≤ 100, 101–199, ≥ 200.</p>
          @error('filter_bounds') <div class="form-error">{{ $message }}</div> @enderror
        </div>
      </div>

      <div class="form-grid" style="grid-template-columns:1fr 1fr 1fr">
        <div class="form-group">
          <label class="form-label" for="f-name_uz">O'zbekcha <span style="color:#D32F2F">*</span></label>
          <input id="f-name_uz" type="text" name="name_uz" class="form-input {{ $errors->has('name_uz') ? 'is-error' : '' }}"
                 value="{{ old('name_uz', ($parameter ?? null)?->translations->firstWhere('lang','uz')?->name) }}"
                 placeholder="Bosib chiqarish tezligi">
          @error('name_uz') <div class="form-error">{{ $message }}</div> @enderror
        </div>
        <div class="form-group">
          <label class="form-label" for="f-name_ru">Ruscha <span style="color:#D32F2F">*</span></label>
          <input id="f-name_ru" type="text" name="name_ru" class="form-input {{ $errors->has('name_ru') ? 'is-error' : '' }}"
                 value="{{ old('name_ru', ($parameter ?? null)?->translations->firstWhere('lang','ru')?->name) }}"
                 placeholder="Скорость печати">
          @error('name_ru') <div class="form-error">{{ $message }}</div> @enderror
        </div>
        <div class="form-group">
          <label class="form-label" for="f-name_en">English <span style="color:#D32F2F">*</span></label>
          <input id="f-name_en" type="text" name="name_en" class="form-input {{ $errors->has('name_en') ? 'is-error' : '' }}"
                 value="{{ old('name_en', ($parameter ?? null)?->translations->firstWhere('lang','en')?->name) }}"
                 placeholder="Print speed">
          @error('name_en') <div class="form-error">{{ $message }}</div> @enderror
        </div>
      </div>

      @include('admin._picture-picker', ['model' => $parameter ?? null, 'hint' => 'Mahsulot sahifasida va katalog filtrida parametr nomi yonida chiqadi. Rasm yuklansa, ikonka o\'rniga ko\'rsatiladi.'])

      <div class="form-actions" style="margin-top:24px">
        <button type="submit" class="btn btn-primary">
          <svg viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
          {{ isset($parameter) ? 'Saqlash' : 'Qo\'shish' }}
        </button>
        <a href="{{ route('admin.parameters.index') }}" class="btn btn-ghost">Bekor qilish</a>
      </div>
    </form>
  </div>
</div>

@isset($parameter)
<div class="card mt-5">
  <div class="card-header">
    <div class="card-title">Qiymatlar</div>
    <span class="card-count">{{ $parameter->values->count() }}</span>
  </div>
  <div class="max-w-3xl p-6">
    @if($errors->hasAny(['value']))<div class="form-error mb-3">{{ $errors->first('value') }}</div>@endif
    @include('admin.parameters._values', ['param' => $parameter])
  </div>
</div>
@else
<p class="mt-3 text-sm text-muted">Qiymatlarni parametr saqlangandan keyin qo'shasiz.</p>
@endisset

@endsection
