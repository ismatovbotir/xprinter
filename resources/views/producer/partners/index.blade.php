@extends('layouts.producer')
@section('title', __('producer.partners'))
@section('breadcrumb', __('producer.partners'))

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">{{ __('producer.partners') }}</div>
        <div class="page-subtitle">{{ __('producer.partners_sub') }}</div>
    </div>
</div>

<div class="card">
    @if($partners->isEmpty())
    <div class="p-12 text-center text-muted">{{ __('producer.partners_none') }}</div>
    @else
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>{{ __('producer.code') }}</th>
                    <th>{{ __('producer.activity') }}</th>
                    <th>{{ __('producer.staff') }}</th>
                    <th>{{ __('producer.badge') }}</th>
                    <th>{{ __('certificates.title') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($partners as $partner)
                <tr>
                    {{-- Counts only, never dealer names: a stable anonymous code instead. --}}
                    <td class="font-mono font-semibold"><a href="{{ route('producer.partners.show', $partner) }}" class="text-blue">{{ $partner->anonymousCode() }}</a></td>
                    <td>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($partner->types ?? [] as $type)
                            <span class="type-tag {{ $type }}">{{ __("producer.type_{$type}") }}</span>
                            @endforeach
                        </div>
                    </td>
                    <td class="font-mono text-ink">{{ $partner->users_count }}</td>
                    <td>
                        <form method="POST" action="{{ route('producer.partners.status', $partner) }}" class="flex min-w-80 items-center gap-2">
                            @csrf @method('PATCH')
                            <select name="manufacturer_status" class="form-input" aria-label="{{ __('producer.badge') }} {{ $partner->anonymousCode() }}">
                                @foreach(['none', 'authorized_partner', 'authorized_distributor'] as $badge)
                                <option value="{{ $badge }}" @selected($partner->manufacturer_status === $badge)>{{ __("producer.badge_{$badge}") }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn btn-secondary">{{ __('producer.save') }}</button>
                        </form>
                    </td>
                    <td class="whitespace-nowrap"><a href="{{ route('producer.partners.show', $partner) }}" class="text-sm font-semibold text-blue">{{ $partner->certificates_count ? $partner->certificates_count.' · '.__('certificates.open') : __('certificates.attach') }}</a></td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="border-t border-line px-5 py-4 text-xs text-muted">{{ __('producer.badge_public') }}</div>
    @endif
</div>
@endsection
