@extends('layouts.admin')
@section('title', 'Asosiy sozlamalar')

@section('content')

<div class="page-header">
  <div>
    <h1 class="page-title">Asosiy sozlamalar</h1>
    <div class="page-subtitle">Xabarnomalar, kontaktlar va ish vaqti</div>
  </div>
</div>

<div class="card mb-5">
  <div class="card-header"><div class="card-title">Xabarnomalar</div></div>
  <div class="flex flex-col gap-5 p-6">
    @foreach([
      'telegram' => ['Telegram', $settings->notify_telegram, $botReady ? null : "TELEGRAM_BOT_TOKEN .env faylida yo'q: xabarlar yuborilmaydi."],
      'mail' => ['Email', $settings->notify_mail, $mailReady ? null : '.env faylida MAIL_MAILER='.config('mail.default').': xatlar yuborilmaydi. Pochta serverini kiriting (MAIL_MAILER=smtp).'],
    ] as $channel => [$name, $on, $problem])
    <form method="POST" action="{{ route('admin.settings.notifications', $channel) }}">
      @csrf @method('PATCH')
      <label class="flex cursor-pointer items-center gap-3">
        <input type="checkbox" role="switch" name="on" value="1" class="peer sr-only" autocomplete="off" onchange="this.form.submit()" @checked($on)>
        <span class="relative h-6 w-11 shrink-0 rounded-full bg-line-hi transition-colors after:absolute after:left-0.5 after:top-0.5 after:size-5 after:rounded-full after:bg-surface after:transition-transform after:content-[''] peer-checked:bg-blue peer-checked:after:translate-x-5 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-blue" aria-hidden="true"></span>
        <span class="font-semibold text-ink">{{ $name }}</span>
        <span class="text-[13px] text-muted">{{ $on ? 'yoqilgan' : "o'chirilgan" }}</span>
      </label>
      @if($problem)<div class="mt-1.5 text-[13px] text-red">{{ $problem }}</div>@endif
    </form>
    @endforeach
    <p class="m-0 text-[13px] text-muted">Barcha xabarnomalarga tegishli: sizga, dilerlarga va xaridorlarga. O'chirilgan paytdagi xabarlar keyin yuborilmaydi. Parolni tiklash xati, botning suhbatdagi javoblari va Telegramni ulash doim ishlaydi.</p>
  </div>
</div>

<form method="POST" action="{{ route('admin.settings.update') }}" style="display:flex;flex-direction:column;gap:20px">
  @csrf
  @method('PUT')

  {{-- Contacts --}}
  <div class="card">
    <div class="card-header">
      <div class="card-title">Kontaktlar va ish vaqti</div>
    </div>
    <div style="padding:24px">

      <div class="form-grid" style="margin-bottom:16px">
        <div class="form-group">
          <label class="form-label" for="f-phone">Telefon</label>
          <input id="f-phone" type="text" name="phone" class="form-input @error('phone') error @enderror"
                 value="{{ old('phone', $settings->phone) }}" placeholder="+998 XX XXX XX XX">
          @error('phone') <span class="form-error">{{ $message }}</span> @enderror
        </div>
        <div class="form-group">
          <label class="form-label" for="f-email">Email</label>
          <input id="f-email" type="email" name="email" class="form-input @error('email') error @enderror"
                 value="{{ old('email', $settings->email) }}" placeholder="info@xprinter.uz">
          @error('email') <span class="form-error">{{ $message }}</span> @enderror
        </div>
      </div>

      <div class="form-grid" style="margin-bottom:16px">
        <div class="form-group">
          <label class="form-label" for="f-telegram">Telegram</label>
          <input id="f-telegram" type="text" name="telegram" class="form-input @error('telegram') error @enderror"
                 value="{{ old('telegram', $settings->telegram) }}" placeholder="xprinter_admin_bot">
          <span class="form-hint">@ belgisisiz username, masalan: xprinter_admin_bot</span>
          @error('telegram') <span class="form-error">{{ $message }}</span> @enderror
        </div>
        <div class="form-group">
          <label class="form-label" for="f-whatsapp">WhatsApp</label>
          <input id="f-whatsapp" type="text" name="whatsapp" class="form-input @error('whatsapp') error @enderror"
                 value="{{ old('whatsapp', $settings->whatsapp) }}" placeholder="+998 XX XXX XX XX">
          @error('whatsapp') <span class="form-error">{{ $message }}</span> @enderror
        </div>
      </div>

      <div class="form-group" style="margin-bottom:16px">
        <label class="form-label" for="f-address">Manzil</label>
        <input id="f-address" type="text" name="address" class="form-input @error('address') error @enderror"
               value="{{ old('address', $settings->address) }}" placeholder="Toshkent, ko'cha, uy raqami">
        @error('address') <span class="form-error">{{ $message }}</span> @enderror
      </div>

      <div class="form-group">
        <label class="form-label">Ish kunlari</label>
        @php($selectedDays = old('work_days', $settings->work_days ?? []))
        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:2px">
          @foreach(\App\Models\SiteSetting::WEEK_DAYS as $key => $day)
          <label style="display:flex;align-items:center;gap:6px;cursor:pointer;padding:8px 12px;border:1px solid var(--line);border-radius:8px;transition:border-color .15s"
                 onmouseover="this.style.borderColor='var(--blue)'" onmouseout="this.style.borderColor='var(--line)'">
            <input type="checkbox" name="work_days[]" value="{{ $key }}"
                   {{ in_array($key, $selectedDays) ? 'checked' : '' }}
                   style="width:16px;height:16px;accent-color:var(--blue);cursor:pointer">
            <span style="font-weight:600;color:var(--ink);font-size:13px">{{ $day['uz'] }}</span>
          </label>
          @endforeach
        </div>
        @error('work_days') <span class="form-error">{{ $message }}</span> @enderror
      </div>

      <div class="form-group" style="margin-top:16px">
        <label class="form-label" for="f-work_time_from">Ish boshlanishi</label>
        <input id="f-work_time_from" type="time" name="work_time_from" class="form-input @error('work_time_from') error @enderror"
               value="{{ old('work_time_from', $settings->work_time_from) }}">
        @error('work_time_from') <span class="form-error">{{ $message }}</span> @enderror
      </div>

      <div class="form-group" style="margin-top:16px">
        <label class="form-label" for="f-work_time_to">Ish tugashi</label>
        <input id="f-work_time_to" type="time" name="work_time_to" class="form-input @error('work_time_to') error @enderror"
               value="{{ old('work_time_to', $settings->work_time_to) }}">
        @error('work_time_to') <span class="form-error">{{ $message }}</span> @enderror
      </div>

    </div>
  </div>

  {{-- Telegram bot --}}
  <div class="card">
    <div class="card-header">
      <div class="card-title">Telegram bot</div>
    </div>
    <div style="padding:24px">
      <p style="font-size:13px;color:var(--muted);line-height:1.6;margin:0 0 16px">
        Bot tokeni <code>.env</code> faylidagi <code>TELEGRAM_BOT_TOKEN</code> qiymatidan olinadi — bu yerda kiritish shart emas.
        Webhookni o'rnatish tugmasi tokenni tekshiradi va Telegram serveriga qayd qilishga urinadi.
      </p>
      <button type="button" id="tgWebhookBtn" class="btn btn-secondary" onclick="setTelegramWebhook()">
        <svg viewBox="0 0 24 24"><path d="M21 5L2 12.5l7 1M21 5l-2.5 15L9 13.5M21 5L9 13.5m0 0V19l3.3-3"/></svg>
        Webhookni sozlash
      </button>
    </div>
  </div>

  {{-- Currency --}}
  <div class="card">
    <div class="card-header">
      <div class="card-title">Valyuta kursi</div>
    </div>
    <div style="padding:24px">

      <div class="form-group">
        <label class="form-label" for="f-usd_rate">USD kursi (1 USD = ? so'm)</label>
        <input id="f-usd_rate" type="number" min="1" name="usd_rate" class="no-arrows form-input @error('usd_rate') error @enderror"
               value="{{ old('usd_rate', $settings->usd_rate) }}" placeholder="12800">
        <span class="form-hint">Dollarda narx kiritgan dilerlarning narxi saytda shu kurs bo'yicha so'mda ko'rsatiladi. O'z kursini kiritgan kompaniyalarga bu kurs ta'sir qilmaydi</span>
        @error('usd_rate') <span class="form-error">{{ $message }}</span> @enderror
      </div>

    </div>
  </div>

  <div class="form-actions">
    <button type="submit" class="btn btn-primary">
      <svg viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
      Saqlash
    </button>
  </div>

</form>

{{-- Telegram webhook result modal --}}
<div id="tgWebhookModalOverlay" class="tg-modal-overlay" onclick="if(event.target===this) this.style.display='none'">
  <div class="tg-modal-box">
    <div class="tg-modal-header">
      <span id="tgWebhookModalTitle">Natija</span>
      <button type="button" class="tg-modal-close" onclick="document.getElementById('tgWebhookModalOverlay').style.display='none'">&times;</button>
    </div>
    <div class="tg-modal-content" id="tgWebhookModalContent"></div>
  </div>
</div>

<style>
  .tg-modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(10, 27, 61, 0.45);
    backdrop-filter: blur(2px);
    z-index: 9998;
    align-items: center;
    justify-content: center;
    padding: 20px;
  }
  .tg-modal-box {
    background: #fff;
    border-radius: 16px;
    width: 100%;
    max-width: 440px;
    max-height: 80vh;
    overflow-y: auto;
    box-shadow: 0 24px 64px rgba(10, 27, 61, 0.18);
  }
  .tg-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 18px 20px;
    border-bottom: 1px solid var(--line);
    font-size: 14px;
    font-weight: 600;
    color: var(--ink);
  }
  .tg-modal-close {
    background: none;
    border: none;
    font-size: 20px;
    line-height: 1;
    color: var(--muted);
    cursor: pointer;
    padding: 0 4px;
  }
  .tg-modal-close:hover { color: var(--ink); }
  .tg-modal-content {
    padding: 20px;
    font-size: 13.5px;
    color: var(--ink-soft);
    line-height: 1.6;
    word-break: break-word;
  }
</style>

<script>
  function setTelegramWebhook() {
    const btn = document.getElementById('tgWebhookBtn');
    const overlay = document.getElementById('tgWebhookModalOverlay');
    const title = document.getElementById('tgWebhookModalTitle');
    const content = document.getElementById('tgWebhookModalContent');

    btn.disabled = true;
    const originalHtml = btn.innerHTML;
    btn.innerHTML = 'Tekshirilmoqda...';

    fetch(@json(route('admin.settings.telegram-webhook')), {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': @json(csrf_token()),
        'Accept': 'application/json',
      },
    })
      .then(res => res.json())
      .then(data => {
        title.textContent = data.ok ? "Muvaffaqiyatli" : "Xatolik";
        title.style.color = data.ok ? 'var(--green)' : '#dc2626';
        content.textContent = data.message;
        overlay.style.display = 'flex';
      })
      .catch(() => {
        title.textContent = "Xatolik";
        title.style.color = '#dc2626';
        content.textContent = "So'rov yuborishda xatolik yuz berdi. Qayta urinib ko'ring.";
        overlay.style.display = 'flex';
      })
      .finally(() => {
        btn.disabled = false;
        btn.innerHTML = originalHtml;
      });
  }
</script>

@endsection
