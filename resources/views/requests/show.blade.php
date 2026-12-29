@extends('layouts.app')
@section('title', __('track.request').' '.$item->number())
@section('robots', 'noindex')
@section('private', '1')

@php
  $company = $item->company;
  $region = $item->region ? ($item->region->translations->firstWhere('lang', app()->getLocale()) ?? $item->region->translations->first())?->name : null;
  $telegram = $item->telegram_chat_id ? null : $item->telegramUrl();
  $time = fn ($date) => $date->timezone('Asia/Tashkent')->format('d.m.Y H:i');
@endphp

@section('content')
<div class="pub-page-header">
  <div class="container">
    <nav class="partner-breadcrumb" aria-label="Breadcrumb"><a href="{{ route('requests.index') }}">← {{ __('track.my') }}</a></nav>
    <h1>{{ __('track.request') }} {{ $item->number() }}</h1>
    <p>{{ $item->subject() }} · {{ $time($item->created_at) }}</p>
  </div>
</div>

<div class="container section-end">
  <div class="mt-8 flex max-w-3xl flex-col gap-4">
    @if(session('passed'))
    <div class="rounded-2xl bg-bg-blue p-5 text-ink" role="status">{{ __('track.passed') }}</div>
    @endif

    <section class="rounded-2xl border border-solid border-line bg-surface p-6">
      <div class="text-[13px] text-muted">{{ __('track.status') }}</div>
      <div class="mt-1 text-2xl font-extrabold tracking-tight text-ink">{{ $item->buyerStatus() }}</div>
      <p class="m-0 mt-2 text-ink-soft">{{ $item->buyerHint() }}</p>
    </section>

    @if($item->reply)
    <section class="rounded-2xl border border-solid border-blue bg-bg-blue p-6">
      <h2 class="m-0 text-base font-bold text-ink">{{ __('track.answer', ['name' => $isLead ? $item->answerer() : $company?->displayName()]) }}</h2>
      <p class="m-0 mt-2 whitespace-pre-line break-words text-ink">{{ $item->reply }}</p>
      @if($item->replied_at)<div class="mt-3 text-[13px] text-muted">{{ $time($item->replied_at) }}</div>@endif
    </section>
    @endif

    @if($company)
    <section class="rounded-2xl border border-solid border-line bg-surface p-6">
      <h2 class="m-0 text-base font-bold text-ink">{{ $company->displayName() }}</h2>
      @if($company->phone)
      <a href="tel:{{ $company->phone }}" class="mt-2 inline-block text-xl font-bold tabular-nums text-blue no-underline">{{ $company->phone }}</a>
      @endif
      @foreach($company->addresses as $address)
      <div class="mt-1 text-sm text-ink-soft">{{ collect([($address->city?->translations->firstWhere('lang', app()->getLocale()) ?? $address->city?->translations->first())?->name, $address->name, $address->description])->filter()->implode(', ') }}</div>
      @endforeach
    </section>
    @endif

    @if($isLead && $item->canPassOn())
    <form method="POST" action="{{ route('requests.pass-on', $item->token) }}" class="flex flex-col gap-3 rounded-2xl border border-solid border-line bg-bg-soft p-6">
      @csrf
      <h2 class="m-0 text-base font-bold text-ink">{{ __('track.pass_on_title') }}</h2>
      <p class="m-0 text-sm text-ink-soft">{{ __('track.pass_on_text') }}</p>
      <div class="flex flex-wrap items-end gap-3">
        <label class="flex min-w-60 flex-1 flex-col gap-1 text-[13px] font-semibold text-ink">{{ __('leads.region') }}
          <select name="region_id" required class="lead-input">
            <option value="">—</option>
            @foreach($regions as $id => $name)<option value="{{ $id }}" @selected((int) old('region_id') === $id)>{{ $name }}</option>@endforeach
          </select>
        </label>
        <button type="submit" class="pub-btn pub-btn-primary">{{ __('track.pass_on') }}</button>
      </div>
      @error('region_id')<span class="lead-error">{{ $message }}</span>@enderror
    </form>
    @endif

    @if($telegram)
    <section class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-solid border-line bg-surface p-6">
      <p class="m-0 min-w-60 flex-1 text-sm text-ink-soft">{{ __('track.telegram_text') }}</p>
      <a href="{{ $telegram }}" target="_blank" rel="noopener noreferrer" class="pub-btn pub-btn-ghost">{{ __('track.telegram') }}</a>
    </section>
    @elseif($item->telegram_chat_id && \App\Models\SiteSetting::notifies('telegram'))
    <p class="m-0 text-sm text-muted">✓ {{ __('track.telegram_on') }}</p>
    @endif

    <section class="rounded-2xl border border-solid border-line bg-surface p-6 text-sm text-ink-soft">
      <h2 class="m-0 mb-2 text-base font-bold text-ink">{{ __('track.yours') }}</h2>
      @if($region)<div>{{ __('leads.region') }}: {{ $region }}</div>@endif
      <p class="m-0 mt-1 whitespace-pre-line break-words">{{ ($isLead ? $item->message : $item->problem) ?: '—' }}</p>
      <p class="m-0 mt-4 text-[13px] text-muted">{{ __('track.keep_link') }}</p>
    </section>
  </div>
</div>
@endsection
