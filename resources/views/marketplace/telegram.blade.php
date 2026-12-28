@extends('layouts.marketplace')
@section('title', __('telegram_link.connect'))
@section('breadcrumb', __('telegram_link.connect'))

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">{{ __('telegram_link.connect') }}</div>
        <div class="page-subtitle">{{ __($user->company ? 'telegram_link.required' : 'telegram_link.required_new') }}</div>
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
