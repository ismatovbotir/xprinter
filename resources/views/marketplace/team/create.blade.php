@extends('layouts.marketplace')
@section('title', __('cabinet.add_operator'))
@section('breadcrumb', __('cabinet.add_operator'))

@section('content')

<div class="page-header">
    <div>
        <div class="page-title">{{ __('cabinet.add_operator') }}</div>
        <div class="page-subtitle">{{ __('cabinet.new_member', ['company' => $company->brand ?? $company->name]) }}</div>
    </div>
    <a href="{{ route('marketplace.team.index') }}" class="btn btn-ghost">
        <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
        {{ __('cabinet.back') }}
    </a>
</div>

<div class="card">
    <div style="padding:24px">
        <form method="POST" action="{{ route('marketplace.team.store') }}">
            @csrf

            <div class="form-group" style="margin-bottom:16px">
                <label class="form-label">{{ __('cabinet.first_name') }} <span style="color:var(--red)">*</span></label>
                <input type="text" name="name" class="form-input @error('name') error @enderror"
                       value="{{ old('name') }}" style="width:100%" required>
                @error('name') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group" style="margin-bottom:16px">
                <label class="form-label">Email <span style="color:var(--red)">*</span></label>
                <input type="email" name="email" class="form-input @error('email') error @enderror"
                       value="{{ old('email') }}" style="width:100%" required>
                @error('email') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px">
                <div class="form-group">
                    <label class="form-label">{{ __('cabinet.password') }} <span style="color:var(--red)">*</span></label>
                    <input type="password" name="password" class="form-input @error('password') error @enderror"
                           style="width:100%" required>
                    @error('password') <span class="form-error">{{ $message }}</span> @enderror
                </div>
                <div class="form-group">
                    <label class="form-label">{{ __('cabinet.password_confirm') }} <span style="color:var(--red)">*</span></label>
                    <input type="password" name="password_confirmation" class="form-input" style="width:100%" required>
                </div>
            </div>

            <div class="form-group" style="margin-bottom:24px">
                <label class="form-label">{{ __('cabinet.ui_language') }} <span style="color:var(--red)">*</span></label>
                <select name="lang" class="form-input" style="width:100%">
                    <option value="uz" {{ old('lang','uz') === 'uz' ? 'selected' : '' }}>O'zbekcha</option>
                    <option value="ru" {{ old('lang') === 'ru' ? 'selected' : '' }}>Русский</option>
                    <option value="en" {{ old('lang') === 'en' ? 'selected' : '' }}>English</option>
                </select>
                @error('lang') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group" style="margin-bottom:16px">
                <label class="form-label">{{ __('cabinet.permissions') }}</label>
                <div style="display:flex;flex-direction:column;gap:8px;margin-top:6px">
                    @foreach(\App\Models\User::PERMISSIONS as $key => $label)
                        <label style="display:flex;align-items:center;gap:10px;font-size:13.5px;color:var(--ink-soft);cursor:pointer">
                            <input type="checkbox" name="permissions[]" value="{{ $key }}"
                                   @checked(in_array($key, old('permissions', ['manage_prices']), true))>
                            {{ __("cabinet.permission.{$key}") }}
                        </label>
                    @endforeach
                </div>
                @error('permissions') <span class="form-error">{{ $message }}</span> @enderror
                @error('permissions.*') <span class="form-error">{{ $message }}</span> @enderror
            </div>

            <div style="background:var(--bg-soft);border-radius:10px;padding:12px 14px;margin-bottom:20px;font-size:13px;color:var(--muted);line-height:1.5">
                {{ __('cabinet.operator_for', ['company' => $company->brand ?? $company->name]) }}
                {{ __('cabinet.operator_note') }}
            </div>

            <div style="display:flex;gap:10px">
                <button type="submit" class="btn btn-primary">
                    <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><line x1="19" y1="8" x2="19" y2="14"/><line x1="22" y1="11" x2="16" y2="11"/></svg>
                    {{ __('cabinet.add') }}
                </button>
                <a href="{{ route('marketplace.team.index') }}" class="btn btn-ghost">{{ __('cabinet.cancel') }}</a>
            </div>
        </form>
    </div>
</div>

@endsection
