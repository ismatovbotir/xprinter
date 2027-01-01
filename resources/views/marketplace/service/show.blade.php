@extends('layouts.marketplace')
@section('title', __('cabinet.service').' '.$item->code)
@section('breadcrumb', __('cabinet.service'))

@section('content')
<div class="page-header">
  <div>
    <h1 class="page-title">{{ __('cabinet.service_no') }} <span style="font-family:'JetBrains Mono',monospace">{{ $item->code }}</span></h1>
    <div class="page-subtitle">{{ $item->created_at->timezone('Asia/Tashkent')->format('d.m.Y H:i') }} · {{ ($item->region?->translations->firstWhere('lang', app()->getLocale()) ?? $item->region?->translations->first())?->name }}@if($item->address) · {{ $item->address->label() }}@endif</div>
  </div>
  <a href="{{ route('marketplace.service.index') }}" class="btn btn-ghost">{{ __('cabinet.list_back') }}</a>
</div>

<div style="display:flex;flex-direction:column;gap:16px">
  <div class="card">
    <div style="padding:24px;display:grid;grid-template-columns:170px 1fr;gap:12px 20px;font-size:14px">
      <div class="form-hint">{{ __('cabinet.customer') }}</div>
      <div style="font-weight:700">{{ $item->name }}</div>

      <div class="form-hint">{{ __('cabinet.phone') }}</div>
      <div>
        @if($isOpen)
          <span style="color:var(--muted)">{{ __('cabinet.visible_after') }}</span>
        @else
          <a href="tel:{{ $item->phone }}" style="font-family:'JetBrains Mono',monospace;font-size:18px;font-weight:700">{{ $item->phone }}</a>
        @endif
      </div>

      <div class="form-hint">{{ __('services.service') }}</div>
      <div class="font-semibold">{{ __("services.kinds.{$item->kind}") }}</div>

      <div class="form-hint">{{ __('cabinet.model') }}</div>
      <div style="font-family:'JetBrains Mono',monospace;font-weight:600">{{ $item->modelLabel() }}</div>

      <div class="form-hint">{{ __('cabinet.serial') }}</div>
      <div>
        @if($item->serial)
          <span style="font-family:'JetBrains Mono',monospace">{{ $item->serial }}</span>
          @if($item->serial_known)
            <span class="badge badge-approved" style="margin-left:8px">{{ __('cabinet.serial_known') }}</span>
          @else
            <span class="badge badge-muted" style="margin-left:8px">{{ __('cabinet.serial_unknown') }}</span>
          @endif
        @else — @endif
      </div>

      <div class="form-hint">{{ __($item->kind === 'repair' ? 'cabinet.problem' : 'services.need') }}</div>
      <div style="white-space:pre-wrap">{{ $item->problem }}</div>

      @if($item->kind === 'repair')
      <div class="form-hint">{{ __('cabinet.bought') }}</div>
      <div>
        {{ $item->purchase_date?->format('d.m.Y') ?? __('cabinet.date_unknown') }}
        · {{ $item->boughtFrom?->displayName() ?? ($item->bought_from_text ?: __('cabinet.seller_unknown')) }}
        @if($item->purchase_date)
          <span class="form-hint">{{ __('cabinet.months_ago', ['months' => (int) $item->purchase_date->diffInMonths(now())]) }}</span>
        @endif
      </div>

      <div class="form-hint">{{ __('cabinet.receipt') }}</div>
      <div>
        @if(!$item->receipt_path) —
        @elseif($isOpen) <span style="color:var(--muted)">{{ __('cabinet.visible_after') }}</span>
        @else <a href="{{ route('marketplace.service.receipt', $item) }}" target="_blank">{{ __('cabinet.open') }}</a>
        @endif
      </div>
      @endif
    </div>
  </div>

  @if($isOpen)
    <form method="POST" action="{{ route('marketplace.service.accept', $item) }}" class="card" style="padding:20px 24px;display:flex;gap:16px;align-items:center;flex-wrap:wrap">
      @csrf
      <button class="btn btn-primary" type="submit">{{ __('cabinet.accept') }}</button>
      <span class="form-hint">{{ __('cabinet.service_sent_all') }}</span>
    </form>
  @else
    <form method="POST" action="{{ route('marketplace.service.update', $item) }}" class="card">
      @csrf @method('PATCH')
      <div class="card-header"><div class="card-title">{{ __('cabinet.work_status') }}</div></div>
      <div style="padding:20px 24px;display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px">
        <div class="form-group">
          <label class="form-label" for="f-status">{{ __('cabinet.status') }}</label>
          <select id="f-status" name="status" class="form-input">
            @foreach(\App\Models\ServiceRequest::STATUSES as $key => $label)
              @continue($key === 'new')
              <option value="{{ $key }}" @selected($item->status === $key)>{{ __("cabinet.service_status.{$key}") }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group">
          <label class="form-label" for="f-warranty">{{ __('cabinet.warranty') }}</label>
          <select id="f-warranty" name="warranty" class="form-input">
            @foreach(\App\Models\ServiceRequest::WARRANTY as $key => $label)
              <option value="{{ $key }}" @selected($item->warranty === $key)>{{ __("cabinet.warranty_type.{$key}") }}</option>
            @endforeach
          </select>
          <div class="form-hint">{{ __('cabinet.warranty_hint') }}</div>
        </div>
        <div class="form-group">
          <label class="form-label" for="f-assigned_user_id">{{ __('cabinet.technician') }}</label>
          <select id="f-assigned_user_id" name="assigned_user_id" class="form-input">
            <option value="">—</option>
            @foreach($team as $member)
              <option value="{{ $member->id }}" @selected($item->assigned_user_id === $member->id)>{{ trim($member->name . ' ' . $member->last_name) }}</option>
            @endforeach
          </select>
        </div>
      </div>
      <div class="form-group px-6 pb-4">
          <label class="form-label" for="service-reply">{{ __('track.reply') }}</label>
          <textarea id="service-reply" name="reply" rows="3" class="form-input" maxlength="1000" placeholder="{{ __('track.reply_service_ph') }}">{{ old('reply', $item->reply) }}</textarea>
          @error('reply')<div class="text-[13px] text-red">{{ $message }}</div>@enderror
          <div class="form-hint">{{ __($item->telegram_chat_id && \App\Models\SiteSetting::notifies('telegram') ? 'track.reply_telegram' : ($item->token ? 'track.reply_page' : 'track.reply_none')) }}</div>
      </div>
      <div style="padding:0 24px 16px" class="form-group">
        <label class="form-label" for="f-center_note">{{ __('cabinet.internal_note') }}</label>
        <textarea id="f-center_note" name="center_note" rows="3" class="form-input" maxlength="2000">{{ old('center_note', $item->center_note) }}</textarea>
      </div>
      <div style="padding:0 24px 20px"><button class="btn btn-primary" type="submit">{{ __('cabinet.save') }}</button></div>
    </form>
  @endif
</div>
@endsection
