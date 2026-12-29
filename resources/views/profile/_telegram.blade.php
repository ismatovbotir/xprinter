{{--
  Connect Telegram (App\Services\TelegramLink): QR code and a window with the steps. Used in the profile and as the owner's step after sign-up.
  The bot connects the account only when the number shared in Telegram is the one saved here.
--}}
@php
  $tgUser = auth()->user();
  $tgUrl  = $tgUser->telegram_chat_id || ! $tgUser->phone ? null : \App\Services\TelegramLink::urlFor($tgUser);
  $tgQr   = $tgUrl ? \App\Services\TelegramLink::qrSvg($tgUrl) : null;
  $tgOpen = ($tgStep ?? false) || session('telegram_open') || request()->boolean('telegram') || $errors->telegramPhone->any();
@endphp
@if($tgUser->telegram_chat_id || app(\App\Services\TelegramBotService::class)->username())
<div class="card col-span-full mb-5" id="telegram">
  <div class="flex flex-wrap items-center justify-between gap-6 p-6">
    @if($tgUser->telegram_chat_id)
      <div>
        <div class="font-bold text-ink">✅ {{ __('telegram_link.connected') }}</div>
        <div class="form-hint">{{ \App\Models\SiteSetting::telegramText('telegram_link.connected_text') }}</div>
      </div>
      <form method="POST" action="{{ route('telegram.link.destroy') }}" @if($tgUser->isOwner()) data-confirm="{{ __('telegram_link.disconnect_owner') }}" @endif>
        @csrf @method('DELETE')
        <button type="submit" class="btn btn-secondary">{{ __('telegram_link.disconnect') }}</button>
      </form>
    @else
      <div class="max-w-xl flex-1 basis-72">
        <div class="mb-1 text-base font-bold text-ink">{{ __('telegram_link.title') }}</div>
        <div class="mb-4 text-sm text-muted">{{ \App\Models\SiteSetting::telegramText($tgUser->isOwner() ? 'telegram_link.text_owner' : 'telegram_link.text_staff') }}</div>
        <button type="button" class="btn btn-primary" data-telegram-open>{{ __('telegram_link.connect') }}</button>
      </div>
      @if($tgQr)
        <div class="rounded-xl border border-line bg-surface p-3" role="img" aria-label="{{ __('telegram_link.qr') }}">{!! $tgQr !!}</div>
      @endif
    @endif
  </div>
</div>

@unless($tgUser->telegram_chat_id)
<dialog id="telegram-dialog" aria-labelledby="telegram-dialog-title"
        class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-line bg-surface p-0 text-ink shadow-card backdrop:bg-ink/45">
  <div class="flex flex-col gap-5 p-6">
    <div class="flex items-start justify-between gap-4">
      <h2 id="telegram-dialog-title" class="m-0 text-lg font-bold text-ink">{{ __('telegram_link.connect') }}</h2>
      <button type="button" data-telegram-close aria-label="{{ __('telegram_link.close') }}"
              class="flex size-8 shrink-0 cursor-pointer items-center justify-center rounded-lg border border-line bg-surface text-lg leading-none text-muted">×</button>
    </div>

    @if($tgUrl)
    <ol class="m-0 flex list-none flex-col gap-4 p-0">
      <li class="flex gap-3">
        <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-blue-soft font-mono text-sm font-bold text-blue-deep">1</span>
        <div class="min-w-0 flex-1">
          <div class="text-sm font-semibold text-ink">{{ __('telegram_link.step1') }}</div>
          <div class="mt-3 flex flex-wrap items-center gap-4">
            <div class="rounded-xl border border-line bg-surface p-2" role="img" aria-label="{{ __('telegram_link.qr') }}">{!! $tgQr !!}</div>
            <a href="{{ $tgUrl }}" target="_blank" rel="noopener" class="btn btn-primary">{{ __('telegram_link.open') }}</a>
          </div>
        </div>
      </li>
      <li class="flex gap-3">
        <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-blue-soft font-mono text-sm font-bold text-blue-deep">2</span>
        <div class="pt-1 text-sm font-semibold text-ink">{{ __('telegram_link.step2') }}</div>
      </li>
      <li class="flex gap-3">
        <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-blue-soft font-mono text-sm font-bold text-blue-deep">3</span>
        <div class="min-w-0 flex-1 pt-1">
          <div class="text-sm font-semibold text-ink">{{ __('telegram_link.step3', ['phone' => $tgUser->phone]) }}</div>
          <div class="form-hint">{{ __('telegram_link.match') }}</div>
        </div>
      </li>
    </ol>
    <div class="rounded-xl bg-bg-blue px-4 py-3 text-[13px] text-ink-soft" role="status">{{ __('telegram_link.waiting') }}</div>
    @endif

    <details @if(! $tgUrl || $errors->telegramPhone->any()) open @endif class="border-t border-line pt-4">
      <summary class="cursor-pointer text-[13px] font-semibold text-blue">{{ __($tgUser->phone ? 'telegram_link.other_phone' : 'telegram_link.need_phone') }}</summary>
      <form method="POST" action="{{ route('telegram.link.phone') }}" class="mt-3 flex flex-col gap-2">
        @csrf @method('PATCH')
        <label class="form-label" for="tg-phone">{{ __('telegram_link.phone') }}</label>
        <div class="flex flex-col gap-2 sm:flex-row">
          <input id="tg-phone" type="tel" name="tg_phone" required maxlength="30" autocomplete="tel" placeholder="+998901234567"
                 value="{{ old('tg_phone', $tgUser->phone) }}" class="form-input min-w-0 flex-1 @error('tg_phone', 'telegramPhone') error @enderror">
          <button type="submit" class="btn {{ $tgUrl ? 'btn-secondary' : 'btn-primary' }} justify-center">{{ __('telegram_link.save_phone') }}</button>
        </div>
        @error('tg_phone', 'telegramPhone')<div class="form-error">{{ $message }}</div>@enderror
      </form>
    </details>
  </div>
</dialog>
<script>
  (function () {
    const dialog = document.getElementById('telegram-dialog');
    document.querySelector('[data-telegram-open]').addEventListener('click', () => dialog.showModal());
    dialog.querySelector('[data-telegram-close]').addEventListener('click', () => dialog.close());
    @if($tgOpen) dialog.showModal(); @endif

    @if($tgUrl)
    // Reload once the bot has linked the chat (stops after the link expires).
    let left = 600;
    const timer = setInterval(function () {
      if (--left < 0) return clearInterval(timer);
      if (document.hidden) return;
      fetch(@json(route('telegram.link.status')), {headers: {Accept: 'application/json'}})
        .then((r) => r.ok ? r.json() : null)
        .then((d) => { if (d && d.connected) { clearInterval(timer); location.replace(location.pathname); } })
        .catch(() => {});
    }, 4000);
    @endif
  })();
</script>
@endunless
@endif
