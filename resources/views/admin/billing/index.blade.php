@extends('layouts.admin')
@section('title', "Obuna va to'lovlar")

@php
  $sum = fn ($n) => \App\Services\Pricing::format((int) $n);
  $statuses = ['not_started' => ['Boshlanmagan', 'badge-muted'], 'trial' => ['Bepul davr', 'badge-new'], 'active' => ["To'langan", 'badge-approved'], 'expired' => ['Muddati tugagan', 'badge-rejected']];
  $billStatuses = ['open' => ["To'lanmagan", 'badge-pending'], 'paid' => ["To'langan", 'badge-approved'], 'cancelled' => ['Bekor qilingan', 'badge-muted']];
  $methods = \App\Models\SubscriptionPayment::METHODS;
@endphp

@section('content')
<div class="page-header">
  <div>
    <h1 class="page-title">Obuna va to'lovlar</h1>
    <div class="page-subtitle">Obuna narxi: {{ $sum($price) }} so'm / oy. Pul bank orqali tushadi, to'lov shu yerda qayd etiladi.</div>
  </div>
  <button type="button" class="btn btn-ghost" data-open="billing-settings">Narx va rekvizitlar</button>
</div>

@if($errors->any())<div class="alert alert-danger mb-4" role="alert">{{ $errors->first() }}</div>@endif
@if(!$siteSettings->payment_details)
<div class="mb-4 rounded-xl border border-line bg-bg-blue px-4 py-3 text-[13px] text-ink-soft">Bank rekvizitlari kiritilmagan: diler hisobda qayerga to'lashni ko'rmaydi. "Narx va rekvizitlar" tugmasini bosib kiriting.</div>
@endif

<div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
  @foreach($tiles as [$label, $value, $unit])
  <div class="card p-4">
    <div class="text-[13px] text-muted">{{ $label }}</div>
    <div class="mt-1 text-2xl font-bold text-ink">{{ $sum($value) }}</div>
    <div class="mt-1 text-xs text-muted">{{ $unit }}</div>
  </div>
  @endforeach
</div>

<nav class="mb-4 flex flex-wrap gap-2" aria-label="Bo'lim">
  @foreach(\App\Http\Controllers\Admin\BillingController::TABS as $key => $label)
  <a href="{{ route('admin.billing.index', ['tab' => $key]) }}" @if($key === $tab) aria-current="page" @endif
     @class(['rounded-full border px-4 py-2 text-[13px] font-semibold no-underline', 'border-blue bg-blue text-white' => $key === $tab, 'border-line bg-surface text-ink-soft hover:border-blue' => $key !== $tab])>{{ $label }}</a>
  @endforeach
</nav>

@if($tab === 'companies')
<section class="card">
  <form method="GET" class="flex flex-wrap items-center gap-3 border-b border-line p-4">
    <input type="search" name="q" value="{{ $search }}" class="form-input w-64" placeholder="Kompaniya yoki INN" aria-label="Qidirish">
    <select name="status" class="form-input w-56" aria-label="Holat" onchange="this.form.submit()">
      @foreach(\App\Http\Controllers\Admin\BillingController::FILTERS as $key => $label)
      <option value="{{ $key }}" @selected($key === $filter)>{{ $label }} ({{ $counts[$key] }})</option>
      @endforeach
    </select>
    <button class="btn btn-ghost">Topish</button>
  </form>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Kompaniya</th><th>Holat</th><th>Muddati</th><th>Jami to'lagan</th><th>Hisob</th><th></th></tr></thead>
      <tbody>
        @forelse($companies as $c)
        @php([$label, $badge] = $statuses[$c->subscriptionStatus()])
        <tr>
          <td><a href="{{ route('admin.companies.show', $c) }}" class="font-semibold text-ink">{{ $c->displayName() }}</a><div class="text-xs text-muted">{{ $c->inn }}</div></td>
          <td><span class="badge {{ $badge }}">{{ $label }}</span></td>
          <td class="tabular-nums">{{ $c->activeUntil()?->format('d.m.Y') ?? '—' }}@if($c->subscriptionActive() && $c->daysLeft() !== null)<div class="text-xs text-muted">{{ $c->daysLeft() }} kun qoldi</div>@endif</td>
          <td class="tabular-nums">{{ $c->paid_total ? $sum($c->paid_total) : '—' }}</td>
          <td>@if($bill = $c->invoices->first())<a href="{{ route('admin.billing.invoices.show', $bill) }}" target="_blank" class="font-mono text-[13px]">{{ $bill->number }}</a><div class="text-xs text-muted">{{ $sum($bill->amount) }} so'm</div>@else — @endif</td>
          <td class="whitespace-nowrap text-right">
            <button type="button" class="btn btn-ghost px-3! py-1.5! text-xs!" data-open="billing-invoice" data-company="{{ $c->id }}" data-name="{{ $c->displayName() }}">Hisob</button>
            <button type="button" class="btn btn-primary px-3! py-1.5! text-xs!" data-open="billing-pay" data-name="{{ $c->displayName() }}" data-action="{{ route('admin.companies.subscription-payments.store', $c) }}" data-months="{{ $bill?->months ?? 1 }}" data-amount="{{ $bill?->amount ?? $price }}">To'lov</button>
          </td>
        </tr>
        @empty
        <tr><td colspan="6" class="py-10! text-center text-muted">Kompaniya topilmadi</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</section>

@elseif($tab === 'invoices')
<section class="card">
  <div class="table-wrap">
    <table>
      <thead><tr><th>№</th><th>Kompaniya</th><th>Oylar</th><th>Summa</th><th>To'lash muddati</th><th>Holat</th><th></th></tr></thead>
      <tbody>
        @forelse($invoices as $bill)
        <tr>
          <td><a href="{{ route('admin.billing.invoices.show', $bill) }}" target="_blank" class="font-mono">{{ $bill->number }}</a><div class="text-xs text-muted">{{ $bill->created_at->format('d.m.Y') }}</div></td>
          <td class="font-medium text-ink">{{ $bill->company->displayName() }}</td>
          <td class="tabular-nums">{{ $bill->months }}</td>
          <td class="tabular-nums">{{ $sum($bill->amount) }}</td>
          <td class="tabular-nums">{{ $bill->due_on->format('d.m.Y') }}@if($bill->isOverdue())<div class="text-xs font-semibold text-red">muddati o'tgan</div>@endif</td>
          <td><span class="badge {{ $billStatuses[$bill->status][1] }}">{{ $billStatuses[$bill->status][0] }}</span></td>
          <td class="whitespace-nowrap text-right">
            @if($bill->status === 'open')
            <form method="POST" action="{{ route('admin.billing.invoices.cancel', $bill) }}" class="inline">@csrf @method('PATCH')<button class="btn btn-ghost px-3! py-1.5! text-xs!">Bekor qilish</button></form>
            <button type="button" class="btn btn-primary px-3! py-1.5! text-xs!" data-open="billing-pay" data-name="{{ $bill->company->displayName() }}" data-action="{{ route('admin.companies.subscription-payments.store', $bill->company) }}" data-months="{{ $bill->months }}" data-amount="{{ $bill->amount }}">To'landi</button>
            @endif
          </td>
        </tr>
        @empty
        <tr><td colspan="7" class="py-10! text-center text-muted">Hisoblar yo'q. Obuna tugashiga 7 kun qolganda hisob o'zi yaratiladi.</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @if($invoices->hasPages())<div class="p-4">{{ $invoices->links() }}</div>@endif
</section>

@else
<section class="card">
  <form method="GET" class="flex flex-wrap items-center gap-3 border-b border-line p-4">
    <input type="hidden" name="tab" value="payments">
    <input type="month" name="month" value="{{ $month->format('Y-m') }}" class="form-input w-52" aria-label="Oy" onchange="this.form.submit()">
    <span class="text-[13px] text-muted">Jami: <b class="text-ink">{{ $sum($payments->whereNull('cancelled_at')->sum('amount')) }} so'm</b></span>
    <a href="{{ route('admin.billing.export', ['month' => $month->format('Y-m')]) }}" class="btn btn-ghost ml-auto">CSV yuklab olish</a>
  </form>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Sana</th><th>Kompaniya</th><th>Summa</th><th>Usul</th><th>Davr</th><th>Izoh</th><th></th></tr></thead>
      <tbody>
        @forelse($payments as $p)
        <tr @class(['line-through opacity-60' => $p->cancelled_at])>
          <td class="tabular-nums">{{ $p->paid_on?->format('d.m.Y') }}<div class="text-xs text-muted">{{ $p->recorder?->name }}</div></td>
          <td class="font-medium text-ink">{{ $p->company->displayName() }}</td>
          <td class="tabular-nums">{{ $sum($p->amount) }}</td>
          <td>{{ $methods[$p->method] ?? $p->method }}</td>
          <td class="tabular-nums">{{ $p->period_from->format('d.m.Y') }} — {{ $p->period_to->format('d.m.Y') }}<div class="text-xs text-muted">{{ $p->months }} oy</div></td>
          <td>{{ $p->note ?: '—' }}</td>
          <td class="text-right">
            @if($p->cancelled_at)<span class="badge badge-muted">Bekor qilingan</span>
            @elseif(in_array($p->id, $lastPayments))
            <button type="button" class="btn btn-ghost px-3! py-1.5! text-xs!" data-open="billing-cancel" data-name="{{ $p->company->displayName() }}, {{ $sum($p->amount) }} so'm" data-action="{{ route('admin.billing.payments.cancel', $p) }}">Bekor qilish</button>
            @endif
          </td>
        </tr>
        @empty
        <tr><td colspan="7" class="py-10! text-center text-muted">Bu oyda to'lov yo'q</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
</section>
@endif

{{-- Windows --}}
<dialog id="billing-pay" aria-labelledby="billing-pay-title" class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-line bg-surface p-0 text-ink shadow-card backdrop:bg-ink/45">
  <form method="POST" class="flex flex-col gap-4 p-6" data-price="{{ $price }}">
    @csrf <input type="hidden" name="from_billing" value="1">
    <div><h2 id="billing-pay-title" class="m-0 text-lg font-bold">To'lovni qayd etish</h2><p class="m-0 mt-1 text-sm text-muted" data-name></p></div>
    <div class="grid grid-cols-2 gap-3">
      <div><label class="form-label" for="pay-months">Oylar</label><input id="pay-months" type="number" name="months" min="1" max="24" required class="form-input"></div>
      <div><label class="form-label" for="pay-amount">Summa (so'm)</label><input id="pay-amount" type="number" name="amount" min="0" required class="no-arrows form-input"></div>
      <div><label class="form-label" for="pay-date">To'lov sanasi</label><input id="pay-date" type="date" name="paid_on" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" required class="form-input"></div>
      <div><label class="form-label" for="pay-method">Usul</label><select id="pay-method" name="method" class="form-input">@foreach($methods as $key => $label)<option value="{{ $key }}">{{ $label }}</option>@endforeach</select></div>
    </div>
    <div><label class="form-label" for="pay-note">Izoh</label><input id="pay-note" name="note" maxlength="255" class="form-input" placeholder="To'lov topshirig'i №"></div>
    <p class="m-0 text-xs text-muted">Obuna muddati uzayadi, egasiga xabar boradi. Summa hisobdan kam bo'lsa, hisob ochiq qoladi.</p>
    <div class="flex justify-end gap-2"><button type="button" class="btn btn-ghost" data-close>Yopish</button><button class="btn btn-primary">Saqlash</button></div>
  </form>
</dialog>

<dialog id="billing-invoice" aria-labelledby="billing-invoice-title" class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-line bg-surface p-0 text-ink shadow-card backdrop:bg-ink/45">
  <form method="POST" action="{{ route('admin.billing.invoices.store') }}" class="flex flex-col gap-4 p-6" data-price="{{ $price }}">
    @csrf <input type="hidden" name="company_id">
    <div><h2 id="billing-invoice-title" class="m-0 text-lg font-bold">To'lov hisobi yaratish</h2><p class="m-0 mt-1 text-sm text-muted" data-name></p></div>
    <div class="grid grid-cols-2 gap-3">
      <div><label class="form-label" for="inv-months">Oylar</label><input id="inv-months" type="number" name="months" min="1" max="24" required class="form-input"></div>
      <div><label class="form-label" for="inv-amount">Summa (so'm)</label><input id="inv-amount" type="number" name="amount" min="1" required class="no-arrows form-input"></div>
    </div>
    <p class="m-0 text-xs text-muted">Hisob egasiga Telegram yoki email orqali yuboriladi. Avvalgi to'lanmagan hisob bekor bo'ladi.</p>
    <div class="flex justify-end gap-2"><button type="button" class="btn btn-ghost" data-close>Yopish</button><button class="btn btn-primary">Yaratish va yuborish</button></div>
  </form>
</dialog>

<dialog id="billing-cancel" aria-labelledby="billing-cancel-title" class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-line bg-surface p-0 text-ink shadow-card backdrop:bg-ink/45">
  <form method="POST" class="flex flex-col gap-4 p-6">
    @csrf @method('PATCH')
    <div><h2 id="billing-cancel-title" class="m-0 text-lg font-bold">To'lovni bekor qilish</h2><p class="m-0 mt-1 text-sm text-muted" data-name></p></div>
    <p class="m-0 text-sm text-ink-soft">Xato kiritilgan to'lov uchun. Obuna muddati to'lovdan oldingi holatga qaytadi, yozuv jurnalda qoladi.</p>
    <div class="flex justify-end gap-2"><button type="button" class="btn btn-ghost" data-close>Yopish</button><button class="btn btn-primary">Bekor qilish</button></div>
  </form>
</dialog>

<dialog id="billing-settings" aria-labelledby="billing-settings-title" class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-line bg-surface p-0 text-ink shadow-card backdrop:bg-ink/45">
  <form method="POST" action="{{ route('admin.billing.settings') }}" class="flex flex-col gap-4 p-6">
    @csrf @method('PUT')
    <h2 id="billing-settings-title" class="m-0 text-lg font-bold">Narx va rekvizitlar</h2>
    <div><label class="form-label" for="set-price">Obuna narxi (so'm / oy)</label><input id="set-price" type="number" name="subscription_price" min="1000" required class="no-arrows form-input" value="{{ old('subscription_price', $price) }}"><div class="form-hint">Yangi hisoblar uchun. Yaratilgan hisoblar o'zgarmaydi.</div></div>
    <div><label class="form-label" for="set-details">Bank rekvizitlari</label><textarea id="set-details" name="payment_details" rows="6" maxlength="2000" class="form-input" placeholder="Tashkilot nomi, INN, hisob raqami, bank, MFO">{{ old('payment_details', $siteSettings->payment_details) }}</textarea><div class="form-hint">Hisobda va diler kabinetida ko'rinadi.</div></div>
    <div class="flex justify-end gap-2"><button type="button" class="btn btn-ghost" data-close>Yopish</button><button class="btn btn-primary">Saqlash</button></div>
  </form>
</dialog>
@endsection

@push('scripts')
<script>
document.querySelectorAll('[data-open^="billing-"]').forEach(function (button) {
  button.addEventListener('click', function () {
    var dialog = document.getElementById(button.dataset.open), form = dialog.querySelector('form'), name = dialog.querySelector('[data-name]');
    if (name) name.textContent = button.dataset.name;
    if (button.dataset.action) form.action = button.dataset.action;
    if (form.company_id) form.company_id.value = button.dataset.company;
    if (form.months) {
      form.months.value = button.dataset.months || 1;
      form.amount.value = button.dataset.amount || form.dataset.price;
    }
    dialog.showModal();
  });
});
document.querySelectorAll('dialog[id^="billing-"]').forEach(function (dialog) {
  var form = dialog.querySelector('form');
  dialog.querySelector('[data-close]').addEventListener('click', function () { dialog.close(); });
  if (form.months) form.months.addEventListener('input', function () { form.amount.value = (parseInt(form.months.value, 10) || 0) * form.dataset.price; });
});
</script>
@endpush
