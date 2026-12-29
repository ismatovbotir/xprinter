@extends('layouts.marketplace')
@section('title', __('telegram_link.connect'))
@section('breadcrumb', __('telegram_link.connect'))

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">{{ __('telegram_link.connect') }}</h1>
        <div class="page-subtitle">{{ $user->company ? \App\Models\SiteSetting::telegramText('telegram_link.required') : __('telegram_link.required_new') }}</div>
    </div>
</div>

@unless($user->company?->isApproved())
@include('marketplace.partials.signup-steps', ['current' => 'telegram'])
@endunless

@if($ready)
@include('profile._telegram', ['tgStep' => true])
@else
<div class="alert alert-danger" role="status">{{ __('telegram_link.unavailable') }} <a href="{{ route('marketplace.telegram') }}" class="font-semibold">{{ __('telegram_link.refresh') }}</a></div>
@endif
@endsection
