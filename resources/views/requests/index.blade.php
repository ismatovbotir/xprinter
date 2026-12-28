@extends('layouts.app')
@section('title', __('track.my'))
@section('robots', 'noindex')
@section('private', '1')

@section('content')
<div class="pub-page-header">
  <div class="container">
    <h1>{{ __('track.my') }}</h1>
    <p>{{ __('track.my_sub') }}</p>
  </div>
</div>

<div class="container section-end">
  @if($items->isEmpty())
  <div class="mt-8 flex flex-col items-start gap-4 rounded-2xl border border-solid border-line bg-bg-soft p-6">
    <p class="m-0 text-ink">{{ __('track.empty') }}</p>
    <a href="{{ route('catalog') }}" class="pub-btn pub-btn-primary">{{ __('track.to_catalog') }}</a>
  </div>
  @else
  <ul class="m-0 mt-8 flex max-w-3xl list-none flex-col gap-3 p-0">
    @foreach($items as $item)
    <li>
      <a href="{{ $item->trackUrl() }}" class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-solid border-line bg-surface p-5 text-ink no-underline transition hover:border-blue">
        <span class="min-w-0">
          <span class="block font-bold">{{ $item->subject() }}</span>
          <span class="block text-[13px] text-muted">{{ $item->number() }} · {{ $item->created_at->timezone('Asia/Tashkent')->format('d.m.Y') }}@if($item->company) · {{ $item->company->displayName() }}@endif</span>
        </span>
        <span class="rounded-full bg-bg-blue px-3 py-1 text-[13px] font-semibold text-blue-deep">{{ $item->buyerStatus() }}</span>
      </a>
    </li>
    @endforeach
  </ul>
  @endif
</div>
@endsection
