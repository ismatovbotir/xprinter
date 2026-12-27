@extends('layouts.marketplace')
@section('title', __('staff.edit'))
@section('breadcrumb', __('staff.edit'))

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">{{ __('staff.edit') }}</div>
        <div class="page-subtitle">{{ trim($operator->name.' '.$operator->last_name) }}</div>
    </div>
    <a href="{{ route('marketplace.team.index') }}" class="btn btn-ghost">
        <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
        {{ __('cabinet.back') }}
    </a>
</div>

<div class="card">
    <form method="POST" action="{{ route('marketplace.team.update', $operator) }}" class="p-6">
        @csrf @method('PUT')
        @include('marketplace.team._form', ['operator' => $operator])
    </form>
</div>
@endsection
