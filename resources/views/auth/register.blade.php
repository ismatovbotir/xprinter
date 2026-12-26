@extends('layouts.auth')

@section('title', "Ro'yxatdan o'tish")

@section('form')
<div class="auth-card">

  <div class="auth-heading">Diler sifatida ro'yxatdan o'ting</div>
  <div class="auth-subheading">Kompaniya akkauntini yarating — admin tasdiqlashidan keyin platforma ochiladi</div>

  <form method="POST" action="{{ route('register') }}">
    @csrf

    <div class="form-group">
      <label for="name" class="form-label">Ism</label>
      <input
        id="name"
        type="text"
        name="name"
        value="{{ old('name') }}"
        placeholder="Ismingiz"
        class="form-input {{ $errors->has('name') ? 'is-invalid' : '' }}"
        required
        autocomplete="given-name"
        autofocus
      >
      @error('name')
        <span class="invalid-feedback">{{ $message }}</span>
      @enderror
    </div>

    <div class="form-group">
      <label for="last_name" class="form-label">Familiya</label>
      <input
        id="last_name"
        type="text"
        name="last_name"
        value="{{ old('last_name') }}"
        placeholder="Familiyangiz"
        class="form-input {{ $errors->has('last_name') ? 'is-invalid' : '' }}"
        required
        autocomplete="family-name"
      >
      @error('last_name')
        <span class="invalid-feedback">{{ $message }}</span>
      @enderror
    </div>

    <div class="form-group">
      <label for="phone" class="form-label">Mobil raqam</label>
      <input
        id="phone"
        type="tel"
        name="phone"
        value="{{ old('phone') }}"
        placeholder="+998 90 123 45 67"
        class="form-input {{ $errors->has('phone') ? 'is-invalid' : '' }}"
        required
        autocomplete="tel"
      >
      @error('phone')
        <span class="invalid-feedback">{{ $message }}</span>
      @enderror
    </div>

    <div class="form-group">
      <label for="email" class="form-label">Email manzil</label>
      <input
        id="email"
        type="email"
        name="email"
        value="{{ old('email') }}"
        placeholder="example@company.com"
        class="form-input {{ $errors->has('email') ? 'is-invalid' : '' }}"
        required
        autocomplete="email"
      >
      @error('email')
        <span class="invalid-feedback">{{ $message }}</span>
      @enderror
    </div>

    <div class="form-group">
      <label for="password" class="form-label">Parol</label>
      <input
        id="password"
        type="password"
        name="password"
        placeholder="Kamida 8 ta belgi"
        class="form-input {{ $errors->has('password') ? 'is-invalid' : '' }}"
        required
        autocomplete="new-password"
      >
      @error('password')
        <span class="invalid-feedback">{{ $message }}</span>
      @enderror
    </div>

    <div class="form-group">
      <label for="password-confirm" class="form-label">Parolni tasdiqlash</label>
      <input
        id="password-confirm"
        type="password"
        name="password_confirmation"
        placeholder="Parolni qayta kiriting"
        class="form-input"
        required
        autocomplete="new-password"
      >
    </div>

    <div class="form-group" style="margin-bottom: 28px">
      <label for="lang" class="form-label">Interfeys tili</label>
      <select id="lang" name="lang" class="form-input">
        @php $langDefault = old('lang', in_array(app()->getLocale(), ['uz', 'ru', 'en']) ? app()->getLocale() : 'uz'); @endphp
        <option value="uz" @selected($langDefault === 'uz')>O'zbekcha</option>
        <option value="ru" @selected($langDefault === 'ru')>Русский</option>
        <option value="en" @selected($langDefault === 'en')>English</option>
      </select>
    </div>

    <button type="submit" class="btn-auth">Ro'yxatdan o'tish</button>
  </form>

</div>

<div class="auth-footer">
  Hisobingiz bormi?
  <a href="{{ route('login') }}" class="auth-link">Kirish</a>
</div>
@endsection
