@extends('layouts.marketplace')
@section('title', __('cabinet.add_operator'))
@section('breadcrumb', __('cabinet.add_operator'))

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">{{ __('cabinet.add_operator') }}</div>
        <div class="page-subtitle">{{ __('cabinet.new_member', ['company' => $company->displayName()]) }}</div>
    </div>
    <a href="{{ route('marketplace.team.index') }}" class="btn btn-ghost">
        <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
        {{ __('cabinet.back') }}
    </a>
</div>

<div class="card">
    <form method="POST" action="{{ route('marketplace.team.store') }}" class="p-6">
        @csrf
        @include('marketplace.team._form', ['operator' => null])
    </form>
</div>
@endsection
