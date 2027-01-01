{{-- Shared by "add" and "edit". $operator: null when adding. --}}
@php $granted = old('_token') ? old('permissions', []) : ($operator ? ($operator->permissions ?? array_keys(\App\Models\User::PERMISSIONS)) : ['manage_prices']); @endphp
<div class="grid gap-4 sm:grid-cols-2">
    <div class="form-group">
        <label class="form-label" for="op-name">{{ __('cabinet.first_name') }} <span class="text-red">*</span></label>
        <input id="op-name" type="text" name="name" class="form-input @error('name') error @enderror" value="{{ old('name', $operator?->name) }}" maxlength="255" required>
        @error('name')<span class="form-error">{{ $message }}</span>@enderror
    </div>
    <div class="form-group">
        <label class="form-label" for="op-last_name">{{ __('cabinet.last_name') }}</label>
        <input id="op-last_name" type="text" name="last_name" class="form-input @error('last_name') error @enderror" value="{{ old('last_name', $operator?->last_name) }}" maxlength="255">
        @error('last_name')<span class="form-error">{{ $message }}</span>@enderror
    </div>
    <div class="form-group">
        <label class="form-label" for="op-email">Email <span class="text-red">*</span></label>
        <input id="op-email" type="email" name="email" class="form-input @error('email') error @enderror" value="{{ old('email', $operator?->email) }}" required>
        @error('email')<span class="form-error">{{ $message }}</span>@enderror
    </div>
    <div class="form-group">
        <label class="form-label" for="op-phone">{{ __('cabinet.phone') }}</label>
        <input id="op-phone" type="tel" name="phone" class="form-input @error('phone') error @enderror" value="{{ old('phone', $operator?->phone) }}" placeholder="+998 90 123 45 67">
        @error('phone')<span class="form-error">{{ $message }}</span>@enderror
        <span class="form-hint">{{ __('staff.phone_hint') }}</span>
    </div>
    <div class="form-group">
        <label class="form-label" for="op-password">{{ __($operator ? 'staff.new_password' : 'cabinet.password') }} @unless($operator)<span class="text-red">*</span>@endunless</label>
        <input id="op-password" type="password" name="password" class="form-input @error('password') error @enderror" autocomplete="new-password" @required(! $operator)>
        @error('password')<span class="form-error">{{ $message }}</span>@enderror
        @if($operator)<span class="form-hint">{{ __('staff.password_keep') }}</span>@endif
    </div>
    <div class="form-group">
        <label class="form-label" for="op-password_confirmation">{{ __('cabinet.password_confirm') }}</label>
        <input id="op-password_confirmation" type="password" name="password_confirmation" class="form-input @error('password_confirmation') error @enderror" autocomplete="new-password" @required(! $operator)>
        @error('password_confirmation')<span class="form-error">{{ $message }}</span>@enderror
    </div>
    <div class="form-group">
        <label class="form-label" for="op-lang">{{ __('cabinet.ui_language') }}</label>
        <select id="op-lang" name="lang" class="form-input">
            @foreach(['uz' => "O'zbekcha", 'ru' => 'Русский', 'en' => 'English'] as $code => $language)
            <option value="{{ $code }}" @selected(old('lang', $operator?->lang ?? 'uz') === $code)>{{ $language }}</option>
            @endforeach
        </select>
        @error('lang')<span class="form-error">{{ $message }}</span>@enderror
    </div>
</div>

@php $locations = $company->addresses()->with('city.translations')->orderBy('id')->get(); @endphp
<div class="form-group mt-5 max-w-md">
    <label class="form-label" for="op-address_id">{{ __('locations.one') }}</label>
    <select id="op-address_id" name="address_id" class="form-input @error('address_id') error @enderror">
        <option value="">{{ __('locations.all') }}</option>
        @foreach($locations as $location)
        <option value="{{ $location->id }}" @selected((string) old('address_id', $operator?->address_id) === (string) $location->id)>{{ $location->label() }}</option>
        @endforeach
    </select>
    @error('address_id')<span class="form-error">{{ $message }}</span>@enderror
    <span class="form-hint">{{ __('locations.employee_hint') }}</span>
</div>

<fieldset class="m-0 mt-5 border-0 p-0">
    <legend class="form-label p-0">{{ __('cabinet.permissions') }}</legend>
    <div class="mt-2 flex flex-col gap-2">
        @foreach($company->grantablePermissions() as $key)
        <label class="flex cursor-pointer items-center gap-2.5 text-sm text-ink-soft">
            <input type="checkbox" name="permissions[]" value="{{ $key }}" class="size-4 accent-blue" @checked(in_array($key, $granted, true))>
            {{ __("cabinet.permission.{$key}") }}
        </label>
        @endforeach
    </div>
    @error('permissions.*')<span class="form-error">{{ $message }}</span>@enderror
</fieldset>

<div class="mt-5 rounded-xl bg-bg-soft px-4 py-3 text-[13px] text-muted">
    {{ __('cabinet.operator_for', ['company' => $company->displayName()]) }} {{ __('cabinet.operator_note') }}
</div>

<div class="mt-5 flex gap-3">
    <button type="submit" class="btn btn-primary">{{ __($operator ? 'cabinet.save' : 'cabinet.add') }}</button>
    <a href="{{ route('marketplace.team.index') }}" class="btn btn-ghost">{{ __('cabinet.cancel') }}</a>
</div>
