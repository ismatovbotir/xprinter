@extends('layouts.auth')

@section('title', __('auth.reset'))

@section('form')
<div class="auth-card">

  <div class="auth-heading">{{ __('auth.reset') }}</div>
  <div class="auth-subheading">{{ __('auth.reset_sub') }}</div>

  @if(session('status'))<div class="auth-status" role="status">{{ session('status') }}</div>@endif

  <form method="POST" action="{{ route('password.email') }}">
    @csrf

    <div class="form-group">
      <label for="email" class="form-label">{{ __('auth.email') }}</label>
      <input id="email" type="email" name="email" class="form-input {{ $errors->has('email') ? 'is-invalid' : '' }}" value="{{ old('email') }}" placeholder="example@mail.com" autocomplete="email" autofocus required>
      @error('email')<span class="invalid-feedback">{{ $message }}</span>@enderror
    </div>

    <button type="submit" class="btn-auth">{{ __('auth.reset_send') }}</button>
  </form>

</div>

<div class="auth-footer">
  <a href="{{ route('login') }}" class="auth-link">{{ __('auth.back_to_login') }}</a>
</div>
@endsection
