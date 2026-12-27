@extends('layouts.auth')

@section('title', __('auth.new_password_title'))

@section('form')
<div class="auth-card">

  <div class="auth-heading">{{ __('auth.new_password_title') }}</div>
  <div class="auth-subheading">{{ __('auth.new_password_sub') }}</div>

  <form method="POST" action="{{ route('password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">

    <div class="form-group">
      <label for="email" class="form-label">{{ __('auth.email') }}</label>
      <input id="email" type="email" name="email" class="form-input {{ $errors->has('email') ? 'is-invalid' : '' }}" value="{{ $email ?? old('email') }}" autocomplete="email" required>
      @error('email')<span class="invalid-feedback">{{ $message }}</span>@enderror
    </div>
    <div class="form-group">
      <label for="password" class="form-label">{{ __('auth.password_label') }}</label>
      <input id="password" type="password" name="password" class="form-input {{ $errors->has('password') ? 'is-invalid' : '' }}" placeholder="{{ __('auth.password_ph') }}" autocomplete="new-password" autofocus required>
      @error('password')<span class="invalid-feedback">{{ $message }}</span>@enderror
    </div>
    <div class="form-group">
      <label for="password-confirm" class="form-label">{{ __('auth.password_confirm') }}</label>
      <input id="password-confirm" type="password" name="password_confirmation" class="form-input " placeholder="{{ __('auth.password_confirm_ph') }}" autocomplete="new-password" required>
    </div>

    <button type="submit" class="btn-auth">{{ __('auth.new_password_save') }}</button>
  </form>

</div>

<div class="auth-footer">
  <a href="{{ route('login') }}" class="auth-link">{{ __('auth.back_to_login') }}</a>
</div>
@endsection
