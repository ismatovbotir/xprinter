@extends('layouts.auth')

@section('title', __('auth.code_title'))

@section('form')
<div class="auth-card">

  <div class="auth-heading">{{ __('auth.two_factor') }}</div>
  <div class="auth-subheading">{{ __('auth.two_factor_sub') }}</div>

  <form method="POST" action="{{ route('two-factor.verify') }}">
    @csrf

    <div class="form-group">
      <label for="code" class="form-label">{{ __('auth.code') }}</label>
      <input
        id="code"
        type="text"
        name="code"
        inputmode="numeric"
        pattern="[0-9]{6}"
        maxlength="6"
        placeholder="123456"
        class="form-input {{ $errors->has('code') ? 'is-invalid' : '' }}"
        style="font-family:'JetBrains Mono',monospace;letter-spacing:0.3em;text-align:center;font-size:20px"
        required
        autocomplete="one-time-code"
        autofocus
      >
      @error('code')
        <span class="invalid-feedback">{{ $message }}</span>
      @enderror
    </div>

    <button type="submit" class="btn-auth">{{ __('auth.confirm') }}</button>
  </form>

</div>

<div class="auth-footer">
  <form method="POST" action="{{ route('logout') }}" style="display:inline">
    @csrf
    <button type="submit" class="auth-link" style="background:none;border:0;cursor:pointer;font:inherit">{{ __('auth.other_account') }}</button>
  </form>
</div>
@endsection
