@extends('layouts.app')
@section('title', $partner->displayName() . ' — ' . __('partners.title'))
@section('robots', 'noindex')

@section('content')
<div class="pub-page-header">
  <div class="container">
    <nav class="partner-breadcrumb" aria-label="Breadcrumb">
      <a href="{{ route('partners.index') }}">← {{ __('partners.title') }}</a>
    </nav>
    <h1>{{ $partner->displayName() }}</h1>
  </div>
</div>

<div class="container section-end">
  <div class="mt-8 flex flex-col items-start gap-4 rounded-2xl border border-line bg-bg-soft p-6">
    <p class="m-0 text-ink">{{ __('subscription_notice.not_selling') }}</p>
    <a href="{{ route('partners.index') }}" class="pub-btn pub-btn-primary">{{ __('partners.all_partners') }}</a>
  </div>
</div>
@endsection
