@extends("layouts.{$panel}")
@section('title', __('part_flow.title'))
@section('breadcrumb', __('part_flow.title'))

@php $locale = app()->getLocale(); @endphp

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">{{ __('part_flow.title') }}</div>
        <div class="page-subtitle">{{ __("part_flow.sub_{$panel}") }}</div>
    </div>
    <a href="{{ route("{$panel}.parts.create") }}" class="btn btn-primary">+ {{ __('part_flow.new') }}</a>
</div>

@if($requests->isNotEmpty())
<div class="card mb-5">
    <div class="card-header"><div class="card-title">{{ __('part_flow.mine') }}</div></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>{{ __('part_flow.name') }}</th><th>{{ __('part_flow.section') }}</th><th>{{ __('part_flow.printers') }}</th><th>{{ __('part_flow.status') }}</th></tr></thead>
            <tbody>
                @foreach($requests as $request)
                <tr>
                    <td class="font-semibold text-ink">{{ $request->name }}@if($request->article)<span class="block font-mono text-xs font-normal text-muted">{{ $request->article }}</span>@endif</td>
                    <td>{{ $request->category->name($locale) }}</td>
                    <td class="tabular-nums">{{ count($request->printer_ids) }}</td>
                    <td><span class="badge badge-{{ $request->status }}">{{ __("part_flow.{$request->status}") }}</span>@if($request->reason)<span class="mt-1 block text-xs text-muted">{{ $request->reason }}</span>@endif</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

<div class="card">
    <div class="card-header"><div class="card-title">{{ __('part_flow.catalog') }}</div></div>
    @if($parts->isEmpty())
    <div class="p-8 text-center text-sm text-muted">{{ __('part_flow.catalog_empty') }}</div>
    @else
    <div class="table-wrap">
        <table>
            <thead><tr><th>{{ __('part_flow.name') }}</th><th>{{ __('part_flow.section') }}</th><th>{{ __('part_flow.printers') }}</th>@if($panel === 'marketplace')<th></th>@endif</tr></thead>
            <tbody>
                @foreach($parts as $part)
                <tr>
                    <td class="font-semibold text-ink">{{ $part->translations->firstWhere('lang', $locale)?->name ?? $part->model_number }}<span class="block font-mono text-xs font-normal text-muted">{{ $part->model_number }}</span></td>
                    <td>{{ $part->category->name($locale) }}</td>
                    <td class="text-[13px]">{{ $part->fits->take(4)->pluck('model_number')->implode(', ') ?: '—' }}@if($part->fits->count() > 4) +{{ $part->fits->count() - 4 }}@endif</td>
                    @if($panel === 'marketplace')
                    <td class="text-right">
                        @if($listed->has($part->id))
                        <span class="text-[13px] text-muted">✓ {{ __('part_flow.in_assortment') }}</span>
                        @else
                        <a href="{{ route('marketplace.assortiment.create', ['product' => $part->id]) }}" class="btn btn-ghost">{{ __('part_flow.add_price') }}</a>
                        @endif
                    </td>
                    @endif
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>
@endsection
