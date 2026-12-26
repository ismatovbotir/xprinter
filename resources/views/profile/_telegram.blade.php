{{-- Connect Telegram: QR + button for the signed-in account (App\Services\TelegramLink). Used in profile and pending pages. --}}
@php
  $tgUser = auth()->user();
  $tgUrl  = $tgUser->telegram_chat_id || ! $tgUser->phone ? null : \App\Services\TelegramLink::urlFor($tgUser);
@endphp
@if($tgUser->telegram_chat_id || app(\App\Services\TelegramBotService::class)->username())
<div class="card col-span-full mb-5">
  <div class="flex flex-wrap items-center justify-between gap-6 p-6">
    @if($tgUser->telegram_chat_id)
      <div>
        <div class="font-bold text-ink">✅ {{ __('telegram_link.connected') }}</div>
        <div class="form-hint">{{ __('telegram_link.connected_text') }}</div>
      </div>
      <form method="POST" action="{{ route('telegram.link.destroy') }}">
        @csrf @method('DELETE')
        <button type="submit" class="btn btn-secondary">{{ __('telegram_link.disconnect') }}</button>
      </form>
    @else
      <div class="max-w-xl flex-1 basis-72">
        <div class="mb-1 text-base font-bold text-ink">{{ __('telegram_link.title') }}</div>
        <div class="mb-4 text-sm text-muted">{{ __($tgUser->isOwner() ? 'telegram_link.text_owner' : 'telegram_link.text_staff') }}</div>
        @if($tgUrl)
          <ol class="mb-5 list-decimal space-y-1 pl-5 text-sm text-ink-soft">
            <li>{{ __('telegram_link.step1') }}</li>
            <li>{{ __('telegram_link.step2') }}</li>
            <li>{{ __('telegram_link.step3', ['phone' => $tgUser->phone]) }}</li>
          </ol>
          <a href="{{ $tgUrl }}" target="_blank" rel="noopener" class="btn btn-primary">{{ __('telegram_link.open') }}</a>
        @else
          <div class="mb-4 text-sm text-ink-soft">{{ __('telegram_link.need_phone') }}</div>
          @unless(request()->routeIs('profile.edit'))
            <a href="{{ route('profile.edit') }}" class="btn btn-primary">{{ __('telegram_link.to_profile') }}</a>
          @endunless
        @endif
      </div>
      @if($tgUrl)
        <div class="rounded-xl border border-line bg-white p-3" role="img" aria-label="QR">{!! \App\Services\TelegramLink::qrSvg($tgUrl) !!}</div>
        <script>
          // Reload once the bot has linked the chat (stops after the link expires).
          (function () {
            var left = 600, timer = setInterval(function () {
              if (--left < 0) return clearInterval(timer);
              if (document.hidden) return;
              fetch(@json(route('telegram.link.status')), {headers: {Accept: 'application/json'}})
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (d) { if (d && d.connected) { clearInterval(timer); location.reload(); } })
                .catch(function () {});
            }, 6000);
          })();
        </script>
      @endif
    @endif
  </div>
</div>
@endif
