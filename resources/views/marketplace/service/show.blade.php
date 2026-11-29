@extends('layouts.marketplace')
@section('title', 'Servis ' . $item->code)
@section('breadcrumb', 'Servis')

@section('content')
<div class="page-header">
  <div>
    <div class="page-title">Servis so'rovi <span style="font-family:'JetBrains Mono',monospace">{{ $item->code }}</span></div>
    <div class="page-subtitle">{{ $item->created_at->format('d.m.Y H:i') }} · {{ $item->region?->translations->firstWhere('lang', 'uz')?->name }}</div>
  </div>
  <a href="{{ route('marketplace.service.index') }}" class="btn btn-ghost">← Ro'yxat</a>
</div>

@foreach(['success', 'error'] as $flash)
  @if(session($flash))<div class="alert alert-{{ $flash === 'error' ? 'danger' : 'success' }}" style="margin-bottom:16px;max-width:820px">{{ session($flash) }}</div>@endif
@endforeach

<div style="max-width:820px;display:flex;flex-direction:column;gap:16px">
  <div class="card">
    <div style="padding:24px;display:grid;grid-template-columns:170px 1fr;gap:12px 20px;font-size:14px">
      <div class="form-hint">Mijoz</div>
      <div style="font-weight:700">{{ $item->name }}</div>

      <div class="form-hint">Telefon</div>
      <div>
        @if($isOpen)
          <span style="color:var(--muted)">Qabul qilgandan keyin ko'rinadi</span>
        @else
          <a href="tel:{{ $item->phone }}" style="font-family:'JetBrains Mono',monospace;font-size:18px;font-weight:700">{{ $item->phone }}</a>
        @endif
      </div>

      <div class="form-hint">Model</div>
      <div style="font-family:'JetBrains Mono',monospace;font-weight:600">{{ $item->modelLabel() }}</div>

      <div class="form-hint">Seriya raqami</div>
      <div>
        @if($item->serial)
          <span style="font-family:'JetBrains Mono',monospace">{{ $item->serial }}</span>
          @if($item->serial_known)
            <span class="badge badge-approved" style="margin-left:8px">Xprinter ro'yxatida bor</span>
          @else
            <span class="badge badge-muted" style="margin-left:8px">Ro'yxatda topilmadi</span>
          @endif
        @else — @endif
      </div>

      <div class="form-hint">Muammo</div>
      <div style="white-space:pre-wrap">{{ $item->problem }}</div>

      <div class="form-hint">Sotib olingan</div>
      <div>
        {{ $item->purchase_date?->format('d.m.Y') ?? 'sana noma\'lum' }}
        · {{ $item->boughtFrom?->displayName() ?? ($item->bought_from_text ?: 'sotuvchi noma\'lum') }}
        @if($item->purchase_date)
          @php $months = (int) $item->purchase_date->diffInMonths(now()); @endphp
          <span class="form-hint">({{ $months }} oy oldin{{ $months < 12 ? ', 12 oylik kafolat muddatida' : ', kafolat muddati o\'tgan' }})</span>
        @endif
      </div>

      <div class="form-hint">Chek / hujjat</div>
      <div>
        @if(!$item->receipt_path) —
        @elseif($isOpen) <span style="color:var(--muted)">Qabul qilgandan keyin ko'rinadi</span>
        @else <a href="{{ route('marketplace.service.receipt', $item) }}" target="_blank">Ochish →</a>
        @endif
      </div>
    </div>
  </div>

  @if($isOpen)
    <form method="POST" action="{{ route('marketplace.service.accept', $item) }}" class="card" style="padding:20px 24px;display:flex;gap:16px;align-items:center;flex-wrap:wrap">
      @csrf
      <button class="btn btn-primary" type="submit">Qabul qilish</button>
      <span class="form-hint">So'rov viloyatdagi barcha servis markazlariga yuborilgan. Birinchi qabul qilgan oladi.</span>
    </form>
  @else
    <form method="POST" action="{{ route('marketplace.service.update', $item) }}" class="card">
      @csrf @method('PATCH')
      <div class="card-header"><div class="card-title">Ish holati</div></div>
      <div style="padding:20px 24px;display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px">
        <div class="form-group">
          <label class="form-label">Holat</label>
          <select name="status" class="form-input">
            @foreach(\App\Models\ServiceRequest::STATUSES as $key => $label)
              @continue($key === 'new')
              <option value="{{ $key }}" @selected($item->status === $key)>{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Kafolat</label>
          <select name="warranty" class="form-input">
            @foreach(\App\Models\ServiceRequest::WARRANTY as $key => $label)
              <option value="{{ $key }}" @selected($item->warranty === $key)>{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Mas'ul usta</label>
          <select name="assigned_user_id" class="form-input">
            <option value="">—</option>
            @foreach($team as $member)
              <option value="{{ $member->id }}" @selected($item->assigned_user_id === $member->id)>{{ trim($member->name . ' ' . $member->last_name) }}</option>
            @endforeach
          </select>
        </div>
      </div>
      <div style="padding:0 24px 16px" class="form-group">
        <label class="form-label">Ichki izoh (mijoz ko'rmaydi)</label>
        <textarea name="center_note" rows="3" class="form-input" maxlength="2000">{{ old('center_note', $item->center_note) }}</textarea>
      </div>
      <div style="padding:0 24px 20px"><button class="btn btn-primary" type="submit">Saqlash</button></div>
    </form>
  @endif
</div>
@endsection
