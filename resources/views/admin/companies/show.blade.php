@extends('layouts.admin')
@section('title', $company->brand ?? $company->name)

@section('content')

<div class="page-header">
  <div>
    @if($company->logo)
    <div class="mb-3 flex items-center gap-3">
      <x-company-logo :company="$company" class="size-16" />
      <form method="POST" action="{{ route('admin.companies.logo.destroy', $company) }}">
        @csrf @method('DELETE')
        <button type="submit" class="btn btn-ghost">Logotipni olib tashlash</button>
      </form>
    </div>
    @endif
    <h1 class="page-title">{{ $company->brand ?? $company->name }}</h1>
    <div class="page-subtitle">
      <span class="badge badge-{{ $company->status }}">
        {{ match($company->status) { 'pending' => 'Kutilmoqda', 'approved' => 'Tasdiqlangan', 'rejected' => 'Rad etildi', default => $company->status } }}
      </span>
    </div>
  </div>
  <div style="display:flex;gap:8px;flex-wrap:wrap">
    @if($company->status === 'pending')
    <button type="button" class="btn btn-danger" id="reject-btn"
            onclick="document.getElementById('reject-panel').style.display='block';this.style.display='none'">
      <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      Rad etish
    </button>
    <form method="POST" action="{{ route('admin.companies.approve', $company) }}">
      @csrf @method('PATCH')
      <button class="btn btn-success">
        <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg>
        Tasdiqlash
      </button>
    </form>
    @endif
    <a href="{{ route('admin.companies.edit', $company) }}" class="btn btn-ghost">
      <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4z"/></svg>
      Tahrirlash
    </a>
    <a href="{{ route('admin.companies.index') }}" class="btn btn-ghost">
      <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
      Orqaga
    </a>
  </div>
</div>

{{-- Reject panel --}}
@if($company->status === 'pending')
<div id="reject-panel" style="display:none;background:#FFF1F2;border:1px solid #FECDD3;border-radius:14px;padding:20px;margin-bottom:20px;max-width:560px">
  <div style="font-size:13px;font-weight:600;color:var(--red);margin-bottom:12px">
    Rad etish sababi yozing — owner bu xabarni ko'radi
  </div>
  <form method="POST" action="{{ route('admin.companies.reject', $company) }}">
    @csrf @method('PATCH')
    <textarea name="admin_note" rows="3" required
              class="form-input {{ $errors->has('admin_note') ? 'is-invalid' : '' }}"
              placeholder="Masalan: INN noto'g'ri, telefon raqam mavjud emas..."
              style="width:100%;resize:vertical;margin-bottom:10px;border-color:#FECDD3">{{ old('admin_note') }}</textarea>
    @error('admin_note')<div class="invalid-feedback" style="display:block;margin-bottom:8px">{{ $message }}</div>@enderror
    <div style="display:flex;gap:8px">
      <button type="submit" class="btn btn-danger">
        <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        Rad etishni tasdiqlash
      </button>
      <button type="button" class="btn btn-ghost"
              onclick="document.getElementById('reject-panel').style.display='none';document.getElementById('reject-btn').style.display=''">
        Bekor qilish
      </button>
    </div>
  </form>
</div>
@endif

{{-- Admin note (if rejected) --}}
@if($company->admin_note)
<div style="background:#FFF1F2;border:1px solid #FECDD3;border-radius:14px;padding:16px 20px;margin-bottom:20px;">
  <div style="font-family:'JetBrains Mono',monospace;font-size:10px;letter-spacing:0.1em;text-transform:uppercase;color:var(--red);font-weight:600;margin-bottom:6px">
    Admin izohi
  </div>
  <div style="font-size:14px;color:var(--ink-soft);line-height:1.6">{{ $company->admin_note }}</div>
</div>
@endif

<div class="two-col">

  {{-- Left: details --}}
  <div style="display:flex;flex-direction:column;gap:16px">

    {{-- Basic info --}}
    <div class="card">
      <div class="card-header"><div class="card-title">Asosiy ma'lumotlar</div></div>
      <div style="padding:20px;display:grid;grid-template-columns:1fr 1fr;gap:16px">
        <div>
          <div style="font-family:'JetBrains Mono',monospace;font-size:9px;text-transform:uppercase;letter-spacing:0.1em;color:var(--faint);margin-bottom:4px">Kompaniya nomi</div>
          <div style="font-weight:600;color:var(--ink)">{{ $company->name ?: '—' }}</div>
        </div>
        <div>
          <div style="font-family:'JetBrains Mono',monospace;font-size:9px;text-transform:uppercase;letter-spacing:0.1em;color:var(--faint);margin-bottom:4px">Brend</div>
          <div style="font-weight:600;color:var(--ink)">{{ $company->brand ?: '—' }}</div>
        </div>
        <div>
          <div style="font-family:'JetBrains Mono',monospace;font-size:9px;text-transform:uppercase;letter-spacing:0.1em;color:var(--faint);margin-bottom:4px">INN</div>
          <div style="font-family:'JetBrains Mono',monospace;font-size:14px;font-weight:700;color:var(--ink)">{{ $company->inn ?: '—' }}</div>
        </div>
        <div>
          <div style="font-family:'JetBrains Mono',monospace;font-size:9px;text-transform:uppercase;letter-spacing:0.1em;color:var(--faint);margin-bottom:4px">Telefon</div>
          <div style="color:var(--ink-soft)">{{ $company->phone ?: '—' }}</div>
        </div>
        <div>
          <div style="font-family:'JetBrains Mono',monospace;font-size:9px;text-transform:uppercase;letter-spacing:0.1em;color:var(--faint);margin-bottom:4px">Huquqiy shakl</div>
          <div style="color:var(--ink-soft)">{{ $company->legal_form ?: '—' }}</div>
        </div>
        <div>
          <div style="font-family:'JetBrains Mono',monospace;font-size:9px;text-transform:uppercase;letter-spacing:0.1em;color:var(--faint);margin-bottom:4px">Faoliyat turi</div>
          <div class="type-tags">
            @foreach($company->types ?? [] as $type)
            <span class="type-tag {{ $type }}">
              {{ match($type) { 'retail' => 'Chakana', 'partner' => 'Hamkor', 'service' => 'Servis', default => $type } }}
            </span>
            @endforeach
          </div>
          @if($company->hasPendingServiceRequest())
          <div style="margin-top:10px;padding:10px 12px;border:1px solid var(--line-hi);border-radius:10px;background:var(--bg-soft)">
            <div style="font-size:12.5px;color:var(--ink-soft);margin-bottom:8px">
              Servis markazi bo'lishni so'radi · {{ $company->service_requested_at->format('d.m.Y H:i') }}
            </div>
            <div style="display:flex;gap:8px">
              <form method="POST" action="{{ route('admin.companies.service-request', $company) }}">
                @csrf @method('PATCH')
                <input type="hidden" name="decision" value="approve">
                <button type="submit" class="btn btn-success">Tasdiqlash</button>
              </form>
              <form method="POST" action="{{ route('admin.companies.service-request', $company) }}">
                @csrf @method('PATCH')
                <input type="hidden" name="decision" value="reject">
                <button type="submit" class="btn btn-danger">Rad etish</button>
              </form>
            </div>
          </div>
          @endif
        </div>
        <div>
          <div style="font-family:'JetBrains Mono',monospace;font-size:9px;text-transform:uppercase;letter-spacing:0.1em;color:var(--faint);margin-bottom:4px">NDS holati</div>
          @if($company->vat_status === 'payer')
          <span class="badge badge-approved">NDS to'lovchi</span>
          @else
          <span class="text-muted">—</span>
          @endif
          @if($company->hasPendingVatRequest())
          <div class="mt-2 rounded-xl border border-line-hi bg-bg-soft px-3 py-2.5">
            <div class="mb-2 text-xs text-ink-soft">Diler aytgani: <strong>NDS to'lovchi</strong> · {{ $company->vat_requested_at->format('d.m.Y H:i') }}</div>
            <div class="flex gap-2">
              @foreach(['approve' => ['Tasdiqlash', 'btn-success'], 'reject' => ['Rad etish', 'btn-danger']] as $decision => [$text, $class])
              <form method="POST" action="{{ route('admin.companies.vat-request', $company) }}">
                @csrf @method('PATCH')
                <input type="hidden" name="decision" value="{{ $decision }}">
                <button type="submit" class="btn {{ $class }}">{{ $text }}</button>
              </form>
              @endforeach
            </div>
          </div>
          @elseif($company->vat_claimed === 'payer' && $company->vat_status !== 'payer')
          <div class="mt-2 text-xs text-ink-soft">
            Diler aytgani: <strong>NDS to'lovchi</strong>.
            <a href="{{ route('admin.companies.edit', $company) }}">Tekshirib, tasdiqlang</a>
          </div>
          @endif
        </div>
        <div>
          <div style="font-family:'JetBrains Mono',monospace;font-size:9px;text-transform:uppercase;letter-spacing:0.1em;color:var(--faint);margin-bottom:4px">Ishlab chiqaruvchi holati</div>
          <span style="font-size:12px;font-weight:600;color:var(--ink-soft)">
            {{ match($company->manufacturer_status) {
              'authorized_partner'      => 'Vakolatli hamkor',
              'authorized_distributor'  => 'Vakolatli distribyutor',
              default                   => 'Oddiy diler',
            } }}
          </span>
        </div>
        <div>
          <div style="font-family:'JetBrains Mono',monospace;font-size:9px;text-transform:uppercase;letter-spacing:0.1em;color:var(--faint);margin-bottom:4px">Ro'yxatdan o'tgan</div>
          <div style="color:var(--muted);font-size:13px">{{ $company->created_at->format('d.m.Y H:i') }}</div>
        </div>
      </div>
    </div>

    @include('admin.companies._certificates')

    {{-- hippo.uz snapshot taken at sign-up --}}
    @if($reg = $company->registry_data)
    <div class="card">
      <div class="card-header">
        <div class="card-title">Reyestr ma'lumotlari (hippo.uz)</div>
        @if(($reg['active'] ?? null) === false)
          <span class="badge badge-rejected">Faol emas</span>
        @endif
      </div>
      <dl class="grid grid-cols-1 gap-4 px-6 py-5 text-sm sm:grid-cols-2">
        @foreach([
          'Rasmiy nomi' => $reg['name'] ?? null,
          'Rahbar' => $reg['director'] ?? null,
          'Manzil' => $reg['address'] ?? null,
          'QQS' => ($reg['vat_payer'] ?? null) ? "To'lovchi" : null,
          'Filial' => $reg['branch']['name'] ?? null,
          'Filial manzili' => $reg['branch']['address'] ?? null,
          'Koordinata' => $reg['branch']['point'] ?? null,
        ] as $label => $value)
        <div>
          <dt class="text-xs text-muted">{{ $label }}</dt>
          <dd class="m-0 text-ink">{{ $value ?: '—' }}</dd>
        </div>
        @endforeach
      </dl>
    </div>
    @endif

    {{-- Users --}}
    @if($company->users->isNotEmpty())
    <div class="card">
      <div class="card-header">
        <div class="card-title">Foydalanuvchilar</div>
        <span class="card-count">{{ $company->users->count() }}</span>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Ism</th>
              <th>Email</th>
              <th style="width:90px">Rol</th>
              <th style="width:70px">Til</th>
            </tr>
          </thead>
          <tbody>
            @foreach($company->users as $u)
            <tr>
              <td style="font-weight:600;color:var(--ink)">{{ $u->name }}</td>
              <td style="font-family:'JetBrains Mono',monospace;font-size:12px;color:var(--muted)">{{ $u->email }}@if($u->phone)<br>{{ $u->phone }}@endif</td>
              <td>
                <span style="font-family:'JetBrains Mono',monospace;font-size:10px;text-transform:uppercase;letter-spacing:0.05em;font-weight:600;color:var(--blue-deep);background:var(--blue-soft);padding:3px 8px;border-radius:6px">
                  {{ $u->role }}
                </span>
              </td>
              <td style="font-family:'JetBrains Mono',monospace;font-size:12px;color:var(--muted);text-transform:uppercase">{{ $u->lang }}</td>
            </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
    @endif

    {{-- Partnership terms --}}
    @php
        $currentTerms = \App\Models\PartnerTerm::current();
        $agreements = $company->agreements()->with(['term', 'user'])->latest('accepted_at')->get();
    @endphp
    @if($currentTerms || $agreements->isNotEmpty())
    <div class="card">
      <div class="card-header">
        <div class="card-title">Hamkorlik shartlari</div>
        @if($currentTerms)
          @if($agreements->contains('partner_term_id', $currentTerms->id))
            <span class="badge badge-approved">v{{ $currentTerms->version }} qabul qilingan</span>
          @else
            <span class="badge badge-pending">v{{ $currentTerms->version }} qabul qilinmagan</span>
          @endif
        @endif
      </div>
      <div style="padding:12px 22px 16px;font-size:13px;color:var(--ink-soft)">
        @forelse($agreements as $a)
          <div style="padding:6px 0;border-bottom:1px solid var(--line)">
            <span style="font-family:'JetBrains Mono',monospace;font-weight:600">v{{ $a->term->version }}</span>
            · {{ $a->accepted_at->format('d.m.Y H:i') }} · {{ $a->user?->name ?? '—' }}
            @if($a->ip)<span class="form-hint"> · IP {{ $a->ip }}</span>@endif
          </div>
        @empty
          <span class="form-hint">Hech qaysi versiya qabul qilinmagan.</span>
        @endforelse
      </div>
    </div>
    @endif

    {{-- Subscription: trial starts with the first product; payments are offline and recorded here --}}
    @php
        $subStatus   = $company->subscriptionStatus();
        $subLabels   = ['not_started' => ['Boshlanmagan', 'badge-pending'], 'trial' => ['Bepul davr', 'badge-approved'],
                        'active' => ["To'langan", 'badge-approved'], 'expired' => ['Muddati tugagan', 'badge-rejected']];
        $subPayments = $company->subscriptionPayments()->with('recorder')->get();
        $monthly     = \App\Models\SiteSetting::current()->subscriptionPrice();
    @endphp
    <div class="card" id="subscription">
      <div class="card-header">
        <div class="card-title">Obuna</div>
        <a href="{{ route('admin.billing.index', ['q' => $company->inn ?: $company->name]) }}" class="ml-auto mr-3 text-[13px]">Hisob va to'lovlar</a>
        <span class="badge {{ $subLabels[$subStatus][1] }}">{{ $subLabels[$subStatus][0] }}</span>
      </div>
      <div style="padding:16px 22px;display:flex;flex-direction:column;gap:14px;font-size:13.5px;color:var(--ink-soft)">
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:12px">
          <div><div class="form-hint">Bepul davr boshlangan</div><strong>{{ $company->trial_started_at?->format('d.m.Y') ?? '—' }}</strong></div>
          <div><div class="form-hint">Bepul davr tugaydi</div><strong>{{ $company->trialEndsAt()?->format('d.m.Y') ?? '—' }}</strong></div>
          <div><div class="form-hint">Faol</div><strong>{{ $company->activeUntil()?->format('d.m.Y') ?? '—' }}</strong>
            @if(!is_null($company->daysLeft()))<span class="form-hint"> ({{ $company->daysLeft() }} kun)</span>@endif</div>
        </div>

        <form method="POST" action="{{ route('admin.companies.subscription-payments.store', $company) }}"
              style="display:grid;grid-template-columns:110px 1fr 1.4fr auto;gap:10px;align-items:end"
              x-data="{ months: 1 }">
          @csrf
          <div class="form-group" style="margin:0">
            <label class="form-label" for="f-months">Oylar</label>
            <input id="f-months" type="number" name="months" min="1" max="24" value="{{ old('months', 1) }}" class="form-input" required
                   x-model.number="months">
          </div>
          <div class="form-group" style="margin:0">
            <label class="form-label" for="f-amount">Summa (so'm)</label>
            <input id="f-amount" type="number" name="amount" min="0" class="no-arrows form-input" required
                   value="{{ old('amount', $monthly) }}" x-bind:value="months * {{ $monthly }}">
          </div>
          <div class="form-group" style="margin:0">
            <label class="form-label" for="f-note">Izoh (to'lov hujjati)</label>
            <input id="f-note" type="text" name="note" maxlength="255" class="form-input" value="{{ old('note') }}" placeholder="Plateja №, sana">
          </div>
          <button type="submit" class="btn btn-primary">To'lovni qayd etish</button>
        </form>
        @error('months')<div class="invalid-feedback" style="display:block">{{ $message }}</div>@enderror
        @error('amount')<div class="invalid-feedback" style="display:block">{{ $message }}</div>@enderror

        @if($subPayments->isNotEmpty())
        <div>
          @foreach($subPayments as $pay)
          <div style="padding:6px 0;border-top:1px solid var(--line);display:flex;gap:12px;flex-wrap:wrap">
            <span style="font-family:'JetBrains Mono',monospace;font-weight:600">{{ $pay->period_from->format('d.m.Y') }} — {{ $pay->period_to->format('d.m.Y') }}</span>
            <span>{{ $pay->months }} oy · {{ number_format($pay->amount, 0, '.', ' ') }} so'm</span>
            <span class="form-hint">{{ ($pay->paid_on ?? $pay->created_at)->format('d.m.Y') }} · {{ $pay->recorder?->name ?? '—' }}{{ $pay->note ? ' · ' . $pay->note : '' }}</span>
          </div>
          @endforeach
        </div>
        @endif
      </div>
    </div>

    {{-- Addresses --}}
    @if($company->addresses->isNotEmpty())
    <div class="card">
      <div class="card-header">
        <div class="card-title">Manzillar</div>
        <span class="card-count">{{ $company->addresses->count() }}</span>
      </div>
      <div style="padding:16px 22px;display:flex;flex-direction:column;gap:10px">
        @foreach($company->addresses as $addr)
        <div style="padding:12px;background:var(--bg-soft);border-radius:10px;font-size:13.5px;color:var(--ink-soft)">
          {{ $addr->name ? "«{$addr->name}» — " : '' }}{{ $addr->description ?? '' }}
        </div>
        @endforeach
      </div>
    </div>
    @endif

  </div>

</div>

@endsection
