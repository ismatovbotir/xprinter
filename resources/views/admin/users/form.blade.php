@extends('layouts.admin')
@section('title', isset($user) ? 'Foydalanuvchini tahrirlash' : 'Yangi foydalanuvchi')

@section('content')

<div class="page-header">
  <div>
    <h1 class="page-title">{{ isset($user) ? 'Foydalanuvchini tahrirlash' : 'Yangi foydalanuvchi' }}</h1>
    <div class="page-subtitle">{{ isset($user) ? $user->email : 'Yangi hisob yaratish' }}</div>
  </div>
  <a href="{{ route('admin.users.index') }}" class="btn btn-ghost">
    <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
    Orqaga
  </a>
</div>

<div class="card">
  <div style="padding:24px">
    <form method="POST" action="{{ isset($user) ? route('admin.users.update', $user) : route('admin.users.store') }}">
      @csrf
      @if(isset($user)) @method('PUT') @endif

      <div class="form-grid" style="margin-bottom:16px">
        <div class="form-group">
          <label class="form-label" for="f-name">Ism <span style="color:#D32F2F">*</span></label>
          <input id="f-name" type="text" name="name" class="form-input {{ $errors->has('name') ? 'error' : '' }}"
                 value="{{ old('name', $user->name ?? '') }}" placeholder="To'liq ism">
          @error('name') <div class="form-error">{{ $message }}</div> @enderror
        </div>
        <div class="form-group">
          <label class="form-label" for="f-email">Email <span style="color:#D32F2F">*</span></label>
          <input id="f-email" type="email" name="email" class="form-input {{ $errors->has('email') ? 'error' : '' }}"
                 value="{{ old('email', $user->email ?? '') }}" placeholder="user@example.com">
          @error('email') <div class="form-error">{{ $message }}</div> @enderror
        </div>
      </div>

      <div class="form-grid mb-4">
        <div class="form-group">
          <label class="form-label" for="last_name">Familiya</label>
          <input id="last_name" type="text" name="last_name" class="form-input" value="{{ old('last_name', $user->last_name ?? '') }}">
          @error('last_name') <div class="form-error">{{ $message }}</div> @enderror
        </div>
        <div class="form-group">
          <label class="form-label" for="phone">Telefon</label>
          <input id="phone" type="tel" name="phone" class="form-input" value="{{ old('phone', $user->phone ?? '') }}" placeholder="+998 90 123 45 67">
          <div class="form-hint">Telegram botga ulanish shu raqam bo'yicha tekshiriladi</div>
          @error('phone') <div class="form-error">{{ $message }}</div> @enderror
        </div>
      </div>

      <div class="form-grid" style="margin-bottom:16px">
        <div class="form-group">
          <label class="form-label" for="f-role">Rol <span style="color:#D32F2F">*</span></label>
          <select id="f-role" name="role" class="form-input {{ $errors->has('role') ? 'error' : '' }}">
            @foreach(['admin','producer','owner','user','client'] as $r)
            <option value="{{ $r }}" {{ old('role', $user->role ?? 'user') === $r ? 'selected' : '' }}>
              {{ ['admin' => 'Admin', 'producer' => 'Zavod vakili', 'owner' => 'Kompaniya egasi', 'user' => 'Operator', 'client' => 'Xaridor'][$r] }}
            </option>
            @endforeach
          </select>
          @error('role') <div class="form-error">{{ $message }}</div> @enderror
        </div>
        <div class="form-group">
          <label class="form-label" for="f-lang">Til <span style="color:#D32F2F">*</span></label>
          <select id="f-lang" name="lang" class="form-input">
            <option value="uz" {{ old('lang', $user->lang ?? 'uz') === 'uz' ? 'selected' : '' }}>O'zbek</option>
            <option value="ru" {{ old('lang', $user->lang ?? 'uz') === 'ru' ? 'selected' : '' }}>Русский</option>
            <option value="en" {{ old('lang', $user->lang ?? 'uz') === 'en' ? 'selected' : '' }}>English</option>
          </select>
        </div>
      </div>

      <div class="form-group" style="margin-bottom:16px">
        <label class="form-label" for="f-company_id">Kompaniya</label>
        <select id="f-company_id" name="company_id" class="form-input">
          <option value="">— Bog'lanmagan —</option>
          @foreach($companies as $company)
          <option value="{{ $company->id }}"
                  {{ old('company_id', $user->company_id ?? '') === $company->id ? 'selected' : '' }}>
            {{ $company->brand ?? $company->name }} @if($company->inn) ({{ $company->inn }}) @endif
          </option>
          @endforeach
        </select>
        <div class="form-hint">Operator uchun majburiy. Tasdiqlangan kompaniyalar ko'rsatiladi</div>
        @error('company_id') <div class="form-error">{{ $message }}</div> @enderror
      </div>

      <div class="form-group" style="margin-bottom:24px">
        <label class="form-label" for="f-password">
          Parol {{ isset($user) ? '(bo\'sh qoldirsa o\'zgarmaydi)' : '' }}
          @unless(isset($user)) <span style="color:#D32F2F">*</span> @endunless
        </label>
        <input id="f-password" type="password" name="password" class="form-input {{ $errors->has('password') ? 'error' : '' }}"
               placeholder="{{ isset($user) ? 'Yangi parol (ixtiyoriy)' : 'Kamida 8 ta belgi' }}"
               autocomplete="new-password">
        @error('password') <div class="form-error">{{ $message }}</div> @enderror
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">
          <svg viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
          {{ isset($user) ? 'Saqlash' : 'Qo\'shish' }}
        </button>
        <a href="{{ route('admin.users.index') }}" class="btn btn-ghost">Bekor qilish</a>
      </div>
    </form>
  </div>
</div>

@endsection
