@extends('layouts.marketplace')
@section('title', __('cabinet.lead_no', ['id' => $lead->id]))
@section('breadcrumb', __('cabinet.leads'))

@section('content')
<div class="page-header">
  <div>
    <h1 class="page-title">{{ __('cabinet.lead_no', ['id' => $lead->id]) }}</h1>
    <div class="page-subtitle">{{ $lead->created_at->timezone('Asia/Tashkent')->format('d.m.Y H:i') }} · {{ Lang::has("cabinet.lead_source.{$lead->source}") ? __("cabinet.lead_source.{$lead->source}") : $lead->source }}{{ $lead->type === 'region' ? ' · '.__('cabinet.by_region') : '' }}</div>
  </div>
  <a href="{{ route('marketplace.leads.index') }}" class="btn btn-ghost">{{ __('cabinet.list_back') }}</a>
</div>

<div style="display:flex;flex-direction:column;gap:16px">
  <div class="card">
    <div style="padding:24px;display:grid;grid-template-columns:160px 1fr;gap:12px 20px;font-size:14px">
      <div class="form-hint">{{ __('cabinet.customer') }}</div>
      <div style="font-weight:700">{{ $lead->name }}</div>

      <div class="form-hint">{{ __('cabinet.phone') }}</div>
      <div>
        @if($isOpen)
          <span style="color:var(--muted)">{{ __('cabinet.visible_after') }}</span>
        @else
          <a href="tel:{{ $lead->phone }}" style="font-family:'JetBrains Mono',monospace;font-size:18px;font-weight:700">{{ $lead->phone }}</a>
        @endif
      </div>

      <div class="form-hint">{{ __('cabinet.model') }}</div>
      <div>
        @if($lead->product && ! $lead->product->is_published)
          <span class="font-mono font-semibold">{{ $lead->model() }}</span>
        @elseif($lead->product && $lead->product->category)
          <a href="{{ route('products.show', [$lead->product->category->slug, $lead->product->slug]) }}" target="_blank" style="font-family:'JetBrains Mono',monospace;font-weight:600">{{ $lead->model() }}</a>
        @else — @endif
      </div>

      @if($lead->address)
      <div class="form-hint">{{ __('locations.one') }}</div>
      <div>{{ $lead->address->label() }}</div>
      @endif

      @if($lead->region)
      <div class="form-hint">{{ __('cabinet.region') }}</div>
      <div>{{ ($lead->region->translations->firstWhere('lang', app()->getLocale()) ?? $lead->region->translations->first())?->name }}</div>
      @endif

      <div class="form-hint">{{ __('cabinet.message') }}</div>
      <div style="white-space:pre-wrap">{{ $lead->message ?: '—' }}</div>
    </div>
  </div>

  @if($lead->passed_on_at)
  <div class="alert border border-line bg-bg-blue text-sm text-ink">{{ __('track.passed_dealer') }}</div>
  @endif

  @if($isOpen)
    <form method="POST" action="{{ route('marketplace.leads.accept', $lead) }}" class="card" style="padding:20px 24px;display:flex;gap:16px;align-items:center;flex-wrap:wrap">
      @csrf
      <button class="btn btn-primary" type="submit">{{ __('cabinet.accept_show') }}</button>
      <span class="form-hint">{{ __('cabinet.lead_sent_all') }}</span>
    </form>
  @else
    <form method="POST" action="{{ route('marketplace.leads.update', $lead) }}" class="card">
      @csrf @method('PATCH')
      <div class="card-header"><div class="card-title">{{ __('cabinet.status') }}</div></div>
      <div style="padding:20px 24px;display:grid;grid-template-columns:1fr 1fr;gap:16px">
        <div class="form-group">
          <label class="form-label" for="f-status">{{ __('cabinet.status') }}</label>
          <select id="f-status" name="status" class="form-input">
            @foreach(\App\Models\Lead::STATUSES as $key => $label)
              <option value="{{ $key }}" @selected($lead->status === $key)>{{ __("cabinet.lead_status.{$key}") }}</option>
            @endforeach
          </select>
        </div>
        <div class="form-group">
          <label class="form-label" for="f-assigned_user_id">{{ __('cabinet.responsible_staff') }}</label>
          <select id="f-assigned_user_id" name="assigned_user_id" class="form-input">
            <option value="">—</option>
            @foreach($team as $member)
              <option value="{{ $member->id }}" @selected($lead->assigned_user_id === $member->id)>{{ trim($member->name . ' ' . $member->last_name) }}</option>
            @endforeach
          </select>
        </div>
      </div>
      <div class="form-group px-6 pb-4">
          <label class="form-label" for="lead-reply">{{ __('track.reply') }}</label>
          <textarea id="lead-reply" name="reply" rows="3" class="form-input" maxlength="1000" placeholder="{{ __('track.reply_ph') }}">{{ old('reply', $lead->reply) }}</textarea>
          @error('reply')<div class="text-[13px] text-red">{{ $message }}</div>@enderror
          <div class="form-hint">{{ __($lead->telegram_chat_id && \App\Models\SiteSetting::notifies('telegram') ? 'track.reply_telegram' : ($lead->token ? 'track.reply_page' : 'track.reply_none')) }}</div>
      </div>
      <div style="padding:0 24px 20px"><button class="btn btn-primary" type="submit">{{ __('cabinet.save') }}</button></div>
    </form>
  @endif
</div>
@endsection
