@extends('layouts.admin')
@section('title', 'AI yordamchi')
@section('breadcrumb', 'AI yordamchi')

@section('content')
@php
  $usd = fn($v) => '$' . number_format($v, $v < 1 ? 4 : 2);
  $featureNames = ['bot_telegram' => 'Telegram bot', 'bot_web' => 'Sayt chati', 'content' => 'Kontent yozish'];
@endphp

<div class="page-header">
  <div>
    <h1 class="page-title">AI yordamchi (Claude)</h1>
    <div class="page-subtitle">Telegram bot va sayt chati uchun javoblar, mahsulot kartochkasi, SEO va maqolalar uchun qoralamalar</div>
  </div>
</div>

@if(session('success'))
<div class="alert alert-success" style="margin-bottom:16px">{{ session('success') }}</div>
@endif

<div style="display:flex;flex-direction:column;gap:20px">

  {{-- Usage --}}
  <div class="card">
    <div class="card-header"><div class="card-title">Holat va sarf</div></div>
    <div style="padding:20px 24px;display:flex;gap:32px;flex-wrap:wrap">
      <div>
        <div class="form-hint">Holat</div>
        @if($settings->enabled && $hasKey)
          <div style="font-weight:700;color:var(--green)">Ishlayapti</div>
        @elseif($settings->enabled)
          <div style="font-weight:700;color:var(--red)">Kalit yo'q</div>
        @else
          <div style="font-weight:700;color:var(--muted)">O'chiq</div>
        @endif
      </div>
      <div><div class="form-hint">Bugun</div><div style="font-family:'JetBrains Mono',monospace;font-weight:700">{{ $usage['today_calls'] }} / {{ $settings->daily_limit ?: '∞' }} · {{ $usd($usage['today_cost']) }}</div></div>
      <div><div class="form-hint">30 kun</div><div style="font-family:'JetBrains Mono',monospace;font-weight:700">{{ $usage['month_calls'] }} · {{ $usd($usage['month_cost']) }}</div></div>
      <div><div class="form-hint">Xatolar (30 kun)</div><div style="font-family:'JetBrains Mono',monospace;font-weight:700;color:{{ $usage['month_failed'] ? 'var(--red)' : 'inherit' }}">{{ $usage['month_failed'] }}</div></div>
    </div>
    @if($usage['by_feature']->isNotEmpty())
    <div style="padding:0 24px 16px;font-size:13px;color:var(--muted)">
      @foreach($usage['by_feature'] as $feature => $count){{ $featureNames[$feature] ?? $feature }}: {{ $count }}@if(!$loop->last) · @endif @endforeach
    </div>
    @endif
    <div style="padding:0 24px 16px;font-size:12px;color:var(--faint)">Narx taxminiy, Anthropic narxlari bo'yicha. Aniq hisob: console.anthropic.com</div>
  </div>

  <form method="POST" action="{{ route('admin.ai.update') }}" style="display:flex;flex-direction:column;gap:20px">
    @csrf
    @method('PUT')

    <div class="card">
      <div class="card-header"><div class="card-title">Asosiy</div></div>
      <div style="padding:24px;display:flex;flex-direction:column;gap:16px">

        <label style="display:flex;gap:10px;align-items:center;font-weight:700">
          <input type="checkbox" name="enabled" value="1" @checked(old('enabled', $settings->enabled))>
          AI yordamchini yoqish
        </label>
        <div class="form-hint" style="margin-top:-8px">O'chiq bo'lsa bot oldingidek qoidalar asosida javob beradi. API xato bersa ham avtomatik shu rejimga o'tadi.</div>

        <div class="form-group">
          <label class="form-label">Anthropic API kaliti</label>
          @if($hasKey)
            <div style="font-size:14px;color:var(--green);font-weight:600">✓ .env faylida o'rnatilgan</div>
          @else
            <div style="font-size:14px;color:var(--red);font-weight:600">.env faylida topilmadi</div>
          @endif
          <span class="form-hint">Kalit faqat serverdagi .env faylida saqlanadi: <code>ANTHROPIC_API_KEY=sk-ant-...</code>, so'ng <code>php artisan config:clear</code> (yoki <code>config:cache</code>). Olish: console.anthropic.com → API keys</span>
        </div>

        <div class="form-group">
          <label class="form-label" for="f-model">Model</label>
          <select id="f-model" name="model" class="form-input">
            @foreach(\App\Models\AiSetting::MODELS as $id => $label)
              <option value="{{ $id }}" @selected(old('model', $settings->model) === $id)>{{ $label }}</option>
            @endforeach
          </select>
        </div>

        <div class="form-group">
          <label class="form-label" for="f-daily_limit">Kunlik limit (so'rovlar soni)</label>
          <input id="f-daily_limit" type="number" name="daily_limit" min="0" class="form-input @error('daily_limit') error @enderror"
                 value="{{ old('daily_limit', $settings->daily_limit) }}" style="max-width:200px">
          <span class="form-hint">Limit tugasa bot qoidalar rejimiga o'tadi. 0 — cheklovsiz.</span>
          @error('daily_limit') <span class="form-error">{{ $message }}</span> @enderror
        </div>

        <div class="form-group">
          <label class="form-label" for="f-daily_budget_usd">Kunlik byudjet (USD)</label>
          <input id="f-daily_budget_usd" type="number" name="daily_budget_usd" min="0" step="0.5" class="no-arrows form-input @error('daily_budget_usd') error @enderror"
                 value="{{ old('daily_budget_usd', $settings->daily_budget_usd ?? 5) }}" style="max-width:200px">
          <span class="form-hint">Bugungi taxminiy xarajat shu summaga yetsa, bot qoidalar rejimiga o'tadi. 0 — cheklovsiz.</span>
          @error('daily_budget_usd') <span class="form-error">{{ $message }}</span> @enderror
        </div>

        <div class="form-group">
          <label class="form-label" for="f-customer_daily_messages">Bir mijozga kuniga xabarlar</label>
          <input id="f-customer_daily_messages" type="number" name="customer_daily_messages" min="1" class="form-input @error('customer_daily_messages') error @enderror"
                 value="{{ old('customer_daily_messages', $settings->customer_daily_messages ?? 30) }}" style="max-width:200px">
          <span class="form-hint">Saytdagi chat. Limit tugasa mijozga Telegram va dilerlar taklif qilinadi.</span>
          @error('customer_daily_messages') <span class="form-error">{{ $message }}</span> @enderror
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><div class="card-title">Qayerda ishlatiladi</div></div>
      <div style="padding:24px;display:flex;flex-direction:column;gap:12px">
        <label style="display:flex;gap:10px;align-items:center">
          <input type="checkbox" name="bot_telegram" value="1" @checked(old('bot_telegram', $settings->bot_telegram))>
          Telegram bot — mijozlar savollariga javob
        </label>
        <label style="display:flex;gap:10px;align-items:center">
          <input type="checkbox" name="bot_web" value="1" @checked(old('bot_web', $settings->bot_web))>
          Sayt chati — mijozlar savollariga javob
        </label>
        <label style="display:flex;gap:10px;align-items:center">
          <input type="checkbox" name="content_tools" value="1" @checked(old('content_tools', $settings->content_tools))>
          Admin uchun kontent: mahsulot kartochkasi, SEO, bilimlar bazasi maqolalari
        </label>
      </div>
    </div>

    <div class="card">
      <div class="card-header"><div class="card-title">Bot qoidalari</div></div>
      <div style="padding:24px;display:flex;flex-direction:column;gap:12px">
        <div style="font-size:13px;color:var(--ink-soft);line-height:1.6">
          Doimiy qoidalar (o'zgarmaydi):
          <ul style="margin:6px 0 0 18px">
            <li>Auto-ID bo'yicha umumiy bilim: shtrix-kodlar, etiketkalar, cheklar, ribbon, ESC/POS, TSPL, ZPL</li>
            <li>Mahsulot sifatida faqat katalogdagi Xprinter modellarini tavsiya qiladi</li>
            <li>Kontakt sifatida faqat tekshirilgan hamkorlar va platforma kontaktlarini beradi</li>
            <li>Narx — faqat "…dan" narxi, chegirma va muddat va'da qilmaydi</li>
            <li>Buyurtma, shikoyat yoki javobsiz savol — administratorga uzatadi</li>
          </ul>
        </div>
        <div class="form-group">
          <label class="form-label" for="f-bot_instructions">Qo'shimcha ko'rsatmalar</label>
          <textarea id="f-bot_instructions" name="bot_instructions" rows="5" class="form-input @error('bot_instructions') error @enderror"
                    placeholder="Masalan: Har javob oxirida Telegram kanalimizni taklif qil. Aksiya: XP-365B uchun bepul etiketka rulon.">{{ old('bot_instructions', $settings->bot_instructions) }}</textarea>
          @error('bot_instructions') <span class="form-error">{{ $message }}</span> @enderror
        </div>
      </div>
    </div>

    <div class="form-actions">
      <button type="submit" class="btn btn-primary">Saqlash</button>
    </div>
  </form>

  {{-- Test --}}
  <div class="card">
    <div class="card-header"><div class="card-title">Botni sinash</div></div>
    <div style="padding:24px;display:flex;flex-direction:column;gap:12px">
      <textarea id="ai-test-q" rows="2" class="form-input" placeholder="Masalan: Do'konim uchun qaysi chek printer yaxshi? Samarqandda kim sotadi?"></textarea>
      <div><button type="button" id="ai-test-btn" class="btn btn-ghost">Savol berish</button></div>
      <div id="ai-test-a" style="white-space:pre-wrap;font-size:14px;line-height:1.6;color:var(--ink-soft)"></div>
    </div>
  </div>
</div>

<script>
document.getElementById('ai-test-btn').addEventListener('click', async (e) => {
  const btn = e.currentTarget, out = document.getElementById('ai-test-a');
  const question = document.getElementById('ai-test-q').value.trim();
  if (!question) return;
  btn.disabled = true; out.textContent = 'Javob kutilmoqda…';
  try {
    const res = await fetch(@json(route('admin.ai.test')), {
      method: 'POST',
      headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token())},
      body: JSON.stringify({question}),
    });
    const data = await res.json();
    out.textContent = data.ok ? data.answer : ('Xato: ' + (data.message || res.status));
  } catch (err) {
    out.textContent = 'Xato: ' + err.message;
  } finally {
    btn.disabled = false;
  }
});
</script>
@endsection
