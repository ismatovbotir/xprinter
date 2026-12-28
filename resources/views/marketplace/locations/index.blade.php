@extends('layouts.marketplace')
@section('title', __('locations.title'))
@section('breadcrumb', __('locations.title'))

@php
    $label = fn ($model) => $model?->translations->firstWhere('lang', app()->getLocale())?->name ?? $model?->translations->first()?->name;
    $uz = fn ($model) => $model->translations->firstWhere('lang', 'uz')?->name;   // the map's addresses come in Uzbek
    // After a failed save the modal reopens with what the owner typed.
    $editing = $errors->any() && old('editing_id') ? $locations->firstWhere('id', (int) old('editing_id')) : null;
@endphp

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">{{ __('locations.title') }}</div>
        <div class="page-subtitle">{{ __('locations.subtitle') }}</div>
    </div>
    <button type="button" class="btn btn-primary shrink-0" data-location-create>
        <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        {{ __('locations.add') }}
    </button>
</div>

<div class="card">
    @if($locations->isEmpty())
    <div class="p-12 text-center text-muted">{{ __('locations.empty') }}</div>
    @else
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>{{ __('locations.name') }}</th>
                    <th>{{ __('locations.city') }}</th>
                    <th>{{ __('locations.street') }}</th>
                    <th class="w-24"></th>
                </tr>
            </thead>
            <tbody>
                @foreach($locations as $location)
                <tr>
                    <td class="font-semibold text-ink">{{ $location->name }}</td>
                    <td>
                        <div class="text-ink">{{ $label($location->city) }}</div>
                        <div class="text-xs text-muted">{{ $label($location->city?->region) }}</div>
                    </td>
                    <td>
                        <div>{{ $location->description ?: '—' }}</div>
                        <div class="flex gap-3 text-xs text-muted">
                            @if($location->postal_code)<span class="font-mono">{{ $location->postal_code }}</span>@endif
                            @if($location->location)
                            <a href="{{ $location->mapUrl() }}" target="_blank" rel="noopener" class="text-blue">{{ __('locations.on_map') }}</a>
                            @endif
                        </div>
                    </td>
                    <td>
                        <div class="flex justify-end gap-2">
                            <button type="button" class="action-btn" title="{{ __('locations.edit') }}" aria-label="{{ __('locations.edit') }}"
                                    data-location-edit="{{ route('marketplace.locations.update', $location) }}"
                                    data-values="{{ json_encode(['editing_id' => $location->id] + $location->only('name', 'city_id', 'description', 'postal_code', 'location')) }}">
                                <svg viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4z"/></svg>
                            </button>
                            <form method="POST" action="{{ route('marketplace.locations.destroy', $location) }}"
                                  data-confirm="{{ __('locations.confirm_delete', ['name' => $location->name]) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="action-btn danger" title="{{ __('locations.delete') }}" aria-label="{{ __('locations.delete') }}">
                                    <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>

<dialog id="location-dialog" aria-labelledby="location-dialog-title"
        class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-line bg-surface p-0 text-ink shadow-card backdrop:bg-ink/45">
    <form method="POST" class="flex flex-col gap-4 p-6"
          action="{{ $editing ? route('marketplace.locations.update', $editing) : route('marketplace.locations.store') }}"
          data-store="{{ route('marketplace.locations.store') }}">
        @csrf
        <input type="hidden" name="_method" value="PUT" @disabled(! $editing)>
        <input type="hidden" name="editing_id" value="{{ $editing?->id }}">

        <h2 id="location-dialog-title" class="m-0 text-lg font-bold text-ink"
            data-add="{{ __('locations.add') }}" data-edit="{{ __('locations.edit') }}">{{ $editing ? __('locations.edit') : __('locations.add') }}</h2>

        <div class="form-group">
            <label class="form-label" for="loc-name">{{ __('locations.name') }}</label>
            <input id="loc-name" name="name" required maxlength="255" class="form-input @error('name') error @enderror"
                   value="{{ old('name') }}" placeholder="{{ __('locations.name_hint') }}">
            @error('name')<div class="form-error" data-error>{{ $message }}</div>@enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
        <div class="form-group">
            <label class="form-label" for="loc-region">{{ __('locations.region') }}</label>
            <select id="loc-region" class="form-input" autocomplete="off">
                <option value="">{{ __('locations.all_regions') }}</option>
                @foreach($regions->sortBy($label) as $region)
                <option value="{{ $region->id }}" data-name="{{ $uz($region) }}">{{ $label($region) }}</option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label class="form-label" for="loc-city">{{ __('locations.city') }}</label>
            <select id="loc-city" name="city_id" required class="form-input @error('city_id') error @enderror">
                <option value="">{{ __('locations.choose_city') }}</option>
                @foreach($regions->sortBy($label) as $region)
                <optgroup label="{{ $label($region) }}" data-region="{{ $region->id }}" data-name="{{ $uz($region) }}">
                    @foreach($region->cities->sortBy($label) as $city)
                    <option value="{{ $city->id }}" data-name="{{ $uz($city) }}" @selected((int) old('city_id') === $city->id)>{{ $label($city) }}</option>
                    @endforeach
                </optgroup>
                @endforeach
            </select>
            @error('city_id')<div class="form-error" data-error>{{ $message }}</div>@enderror
        </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-[2fr_1fr]">
            <div class="form-group">
                <label class="form-label" for="loc-street">{{ __('locations.street') }}</label>
                <input id="loc-street" name="description" required maxlength="500" class="form-input @error('description') error @enderror"
                       value="{{ old('description') }}">
                @error('description')<div class="form-error" data-error>{{ $message }}</div>@enderror
                <div id="loc-suggestion" class="form-hint" role="status" hidden>{{ __('locations.from_pin') }} <span data-text class="text-ink"></span>
                    <button type="button" class="cursor-pointer border-0 bg-transparent p-0 font-semibold text-blue underline">{{ __('locations.use') }}</button></div>
            </div>
            <div class="form-group">
                <label class="form-label" for="loc-postal">{{ __('locations.postal_code') }}</label>
                <input id="loc-postal" name="postal_code" maxlength="20" class="form-input @error('postal_code') error @enderror"
                       value="{{ old('postal_code') }}" placeholder="100000">
                @error('postal_code')<div class="form-error" data-error>{{ $message }}</div>@enderror
            </div>
        </div>

        <div class="form-group">
            <label class="form-label" for="loc-map">{{ __('locations.map') }} ({{ __('locations.optional') }})</label>
            <div id="loc-map-box" class="relative isolate mb-2 h-72 overflow-hidden rounded-xl border border-line bg-bg-soft" hidden
                 data-yandex-key="{{ config('services.yandex.maps_key') }}" data-yandex-lang="{{ app()->getLocale() === 'en' ? 'en_RU' : 'ru_RU' }}"></div>
            <div class="flex flex-col gap-2 sm:flex-row">
                <input id="loc-map" name="location" maxlength="2000" class="form-input min-w-0 flex-1 @error('location') error @enderror" value="{{ old('location') }}" placeholder="41.311100, 69.279700">
                <a id="loc-yandex" href="https://yandex.uz/maps/" target="_blank" rel="noopener" class="btn btn-ghost shrink-0 justify-center">{{ __('locations.open_yandex') }}</a>
            </div>
            <div class="form-hint" id="loc-map-hint" data-pin="{{ __('locations.map_pin_hint') }}">{{ __('locations.map_hint') }}</div>
            @error('location')<div class="form-error" data-error>{{ $message }}</div>@enderror
        </div>

        <div class="flex justify-end gap-3 pt-2">
            <button type="button" class="btn btn-ghost" data-location-close>{{ __('locations.cancel') }}</button>
            <button type="submit" class="btn btn-primary">{{ __('locations.save') }}</button>
        </div>
    </form>
</dialog>

<script>
(function () {
    const dialog = document.getElementById('location-dialog');
    const form = dialog.querySelector('form');
    const title = document.getElementById('location-dialog-title');
    const fields = ['editing_id', 'name', 'city_id', 'description', 'postal_code', 'location'];

    function open(action, values) {
        form.action = action || form.dataset.store;
        form.elements._method.disabled = !action;
        fields.forEach((field) => { form.elements[field].value = values[field] ?? ''; });
        form.querySelectorAll('[data-error]').forEach((el) => el.remove());
        form.querySelectorAll('.error').forEach((el) => el.classList.remove('error'));
        title.textContent = action ? title.dataset.edit : title.dataset.add;
        dialog.showModal();
        document.dispatchEvent(new Event('location:open'));
    }

    document.querySelector('[data-location-create]').addEventListener('click', () => open(null, {}));
    document.querySelectorAll('[data-location-edit]').forEach((button) => {
        button.addEventListener('click', () => open(button.dataset.locationEdit, JSON.parse(button.dataset.values)));
    });
    dialog.querySelector('[data-location-close]').addEventListener('click', () => dialog.close());

    // Opens Yandex Maps on the city and street typed in the form.
    document.getElementById('loc-yandex').addEventListener('click', function () {
        const city = form.elements.city_id.selectedOptions[0];
        const text = city?.value ? [city.parentElement.label, city.text, form.elements.description.value].filter(Boolean).join(', ') : '';
        this.href = 'https://yandex.uz/maps/' + (text ? '?' + new URLSearchParams({text: text}) : '');
    });

    @if($errors->any()) dialog.showModal(); @endif
})();
</script>
@vite('resources/js/location-map.js')
@endsection
