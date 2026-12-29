@extends('layouts.marketplace')
@section('title', __('part_flow.new'))
@section('breadcrumb', __('part_flow.title'))

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">{{ __('part_flow.new') }}</h1>
        <div class="page-subtitle">{{ __('part_flow.new_sub') }}</div>
    </div>
    <a href="{{ route('marketplace.parts.index') }}" class="btn btn-ghost">{{ __('cabinet.back') }}</a>
</div>
<livewire:part-wizard />
@endsection
