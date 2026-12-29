{{-- Dealers and the producer: same page, own panel layout (ProfileController). --}}
@extends($layout ?? 'layouts.marketplace')
@section('title', __('cabinet.profile'))
@section('breadcrumb', __('cabinet.profile'))

@section('content')

<div class="page-header">
  <div>
    <h1 class="page-title">{{ __('cabinet.my_profile') }}</h1>
    <div class="page-subtitle">{{ __('cabinet.profile_sub') }}</div>
  </div>
</div>

<div class="grid grid-cols-1 gap-5 lg:grid-cols-2">

  @include('profile._telegram')

  {{-- Profile form --}}
  <div class="card">
    <div class="card-header">
      <div class="card-title">{{ __('cabinet.edit_details') }}</div>
    </div>
    <div style="padding:24px">
      <form method="POST" action="{{ route('profile.update') }}">
        @csrf @method('PUT')

        <div class="mb-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
          <div class="form-group">
            <label class="form-label" for="f-name">{{ __('cabinet.first_name') }} <span style="color:#D32F2F">*</span></label>
            <input id="f-name" type="text" name="name"
                   class="form-input @error('name') error @enderror"
                   value="{{ old('name', $user->name) }}" required>
            @error('name') <span class="form-error">{{ $message }}</span> @enderror
          </div>
          <div class="form-group">
            <label class="form-label" for="f-last_name">{{ __('cabinet.last_name') }}</label>
            <input id="f-last_name" type="text" name="last_name"
                   class="form-input @error('last_name') error @enderror"
                   value="{{ old('last_name', $user->last_name) }}"
                   placeholder="{{ __('cabinet.optional') }}">
            @error('last_name') <span class="form-error">{{ $message }}</span> @enderror
          </div>
        </div>

        <div class="form-group" style="margin-bottom:16px">
          <label class="form-label">Email</label>
          <input type="email" class="form-input"
                 value="{{ $user->email }}" disabled
                 style="background:var(--bg-soft);color:var(--muted);cursor:not-allowed">
          <span class="form-hint">{{ __('cabinet.email_fixed') }}</span>
        </div>

        <div class="form-group" style="margin-bottom:16px">
          <label class="form-label" for="f-phone">{{ __('cabinet.phone') }}</label>
          <input id="f-phone" type="text" name="phone"
                 class="form-input @error('phone') error @enderror"
                 value="{{ old('phone', $user->phone) }}"
                 placeholder="+998901234567">
          @error('phone') <span class="form-error">{{ $message }}</span> @enderror
        </div>

        <div class="form-group" style="margin-bottom:24px">
          <label class="form-label" for="f-lang">{{ __('cabinet.ui_language') }}</label>
          <select id="f-lang" name="lang" class="form-input">
            <option value="uz" {{ old('lang', $user->lang) === 'uz' ? 'selected' : '' }}>O'zbekcha</option>
            <option value="ru" {{ old('lang', $user->lang) === 'ru' ? 'selected' : '' }}>Русский</option>
            <option value="en" {{ old('lang', $user->lang) === 'en' ? 'selected' : '' }}>English</option>
          </select>
        </div>

        @if($user->isOwner())
        <label class="mb-6 flex cursor-pointer items-center gap-2.5 text-sm text-ink-soft">
          <input type="hidden" name="daily_report" value="0">
          <input type="checkbox" name="daily_report" value="1" class="size-4 accent-blue" @checked(old('daily_report', $user->daily_report))>
          {{ __('telegram_link.daily') }}
        </label>
        @endif

        <div style="display:flex;gap:10px">
          <button type="submit" class="btn btn-primary">
            <svg viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
            {{ __('cabinet.save') }}
          </button>
        </div>
      </form>
    </div>
  </div>

  {{-- Account info --}}
  <div class="card" style="align-self:start">
    <div class="card-header">
      <div class="card-title">{{ __('cabinet.account') }}</div>
    </div>
    <div style="padding:24px">
      <div style="display:flex;align-items:center;gap:14px;margin-bottom:20px">
        <div class="user-avatar" style="width:52px;height:52px;font-size:18px;border-radius:14px">
          {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
        </div>
        <div>
          <div style="font-weight:700;color:var(--ink);font-size:15px">
            {{ $user->name }}{{ $user->last_name ? ' ' . $user->last_name : '' }}
          </div>
          <div style="font-size:13px;color:var(--muted)">{{ $user->email }}</div>
          @if($user->company)
          <div style="font-size:12px;color:var(--muted);margin-top:2px">{{ $user->company->brand ?? $user->company->name }}</div>
          @endif
        </div>
      </div>

      <div style="display:flex;flex-direction:column;gap:10px">
        <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 12px;background:var(--bg-soft);border-radius:10px">
          <span style="font-size:13px;color:var(--muted)">{{ __('cabinet.role') }}</span>
          <span style="font-family:'JetBrains Mono',monospace;font-size:11px;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:var(--blue-deep);background:var(--blue-soft);padding:3px 10px;border-radius:20px">
            {{ __($user->isProducer() ? 'producer.role' : ($user->isOwner() ? 'cabinet.role_owner' : 'cabinet.role_operator')) }}
          </span>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 12px;background:var(--bg-soft);border-radius:10px">
          <span style="font-size:13px;color:var(--muted)">{{ __('cabinet.language') }}</span>
          <span style="font-family:'JetBrains Mono',monospace;font-size:11px;font-weight:600;letter-spacing:0.08em;text-transform:uppercase;color:var(--ink)">
            {{ strtoupper($user->lang) }}
          </span>
        </div>
        <div style="display:flex;justify-content:space-between;align-items:center;padding:10px 12px;background:var(--bg-soft);border-radius:10px">
          <span style="font-size:13px;color:var(--muted)">{{ __('cabinet.registered') }}</span>
          <span style="font-size:13px;color:var(--ink)">{{ $user->created_at->format('d.m.Y') }}</span>
        </div>
      </div>
    </div>
  </div>

  @include('profile._password')
  @include('profile._two-factor')
  @include('profile._tour')

</div>

@endsection
