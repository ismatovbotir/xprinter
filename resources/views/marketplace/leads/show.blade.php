@extends('layouts.marketplace')
@section('title', "So'rov #" . $lead->id)
@section('breadcrumb', "So'rovlar")

@section('content')
<div class="page-header">
  <div>
    <div class="page-title">So'rov #{{ $lead->id }}</div>
    <div class="page-subtitle">{{ $lead->created_at->format('d.m.Y H:i') }} · {{ \App\Models\Lead::SOURCES[$lead->source] ?? $lead->source }}{{ $lead->type === 'region' ? " · viloyat bo'yicha" : '' }}</div>
  </div>
  <a href="{{ route('marketplace.leads.index') }}" class="btn btn-ghost">← Ro'yxat</a>
</div>

@foreach(['success', 'error'] as $flash)
  @if(session($flash))<div class="alert alert-{{ $flash === 'error' ? 'danger' : 'success' }}" style="margin-bottom:16px;max-width:760px">{{ session($flash) }}</div>@endif
@endforeach

<div style="max-width:760px;display:flex;flex-direction:column;gap:16px">
  <div class="card">
    <div style="padding:24px;display:grid;grid-template-columns:160px 1fr;gap:12px 20px;font-size:14px">
      <div class="form-hint">Mijoz</div>
      <div style="font-weight:700">{{ $lead->name }}</div>

      <div class="form-hint">Telefon</div>
      <div>
        @if($isOpen)
          <span style="color:var(--muted)">Qabul qilgandan keyin ko'rinadi</span>
        @else
          <a href="tel:{{ $lead->phone }}" style="font-family:'JetBrains Mono',monospace;font-size:18px;font-weight:700">{{ $lead->phone }}</a>
        @endif
      </div>

      <div class="form-hint">Model</div>
      <div>
        @if($lead->product && $lead->product->category)
          <a href="{{ route('products.show', [$lead->product->category->slug, $lead->product->slug]) }}" target="_blank" style="font-family:'JetBrains Mono',monospace;font-weight:600">{{ $lead->product->model_number }}</a>
        @else — @endif
      </div>

      @if($lead->region)
      <div class="form-hint">Viloyat</div>
      <div>{{ $lead->region->translations->firstWhere('lang', 'uz')?->name }}</div>
      @endif

      <div class="form-hint">Xabar</div>
      <div style="white-space:pre-wrap">{{ $lead->message ?: '—' }}</div>
    </div>
  </div>

  @if($isOpen)
    <form method="POST" action="{{ route('marketplace.leads.accept', $lead) }}" class="card" style="padding:20px 24px;display:flex;gap:16px;align-items:center;flex-wrap:wrap">
      @csrf
      <button class="btn btn-primary" type="submit">Qabul qilish va raqamni ko'rish</button>
      <span class="form-hint">So'rov viloyatdagi barcha dilerlarga yuborilgan. Birinchi qabul qilgan oladi.</span>
    </form>
  @else
    <form method="POST" action="{{ route('marketplace.leads.update', $lead) }}" class="card">
      @csrf @method('PATCH')
      <div class="card-header"><div class="card-title">Holat</div></div>
      <div style="padding:20px 24px;display:grid;grid-template-columns:1fr 1fr;gap:16px">
        <div class="form-group">
          <label class="form-label">Holat</label>
          <select name="status" class="form-input">
            @foreach(\App\Models\Lead::STATUSES as $key => $label)
              <option value="{{ $key }}" @selected($lead->status === $key)>{{ $label }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Mas'ul xodim</label>
          <select name="assigned_user_id" class="form-input">
            <option value="">—</option>
            @foreach($team as $member)
              <option value="{{ $member->id }}" @selected($lead->assigned_user_id === $member->id)>{{ trim($member->name . ' ' . $member->last_name) }}</option>
            @endforeach
          </select>
        </div>
      </div>
      <div style="padding:0 24px 20px"><button class="btn btn-primary" type="submit">Saqlash</button></div>
    </form>
  @endif
</div>
@endsection
