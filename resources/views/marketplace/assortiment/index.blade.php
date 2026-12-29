@extends('layouts.marketplace')
@section('title', __('cabinet.assortment'))
@section('breadcrumb', __('cabinet.assortment'))

@section('content')

<div class="page-header">
    <div>
        <h1 class="page-title">{{ __('cabinet.assortment') }} <x-help-icon section="marketplace.assortiment" /></h1>
        <div class="page-subtitle">{{ __('cabinet.assortment_sub', ['company' => $company->brand ?? $company->name]) }}</div>
    </div>
    <a href="{{ route('marketplace.assortiment.create') }}" class="btn btn-primary">
        <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        {{ __('cabinet.add_product') }}
    </a>
</div>

<div class="card">
    @if($items->isEmpty())
    <div style="padding:64px;text-align:center;color:var(--muted)">
        <svg viewBox="0 0 24 24" style="width:48px;height:48px;stroke:var(--faint);fill:none;stroke-width:1.5;stroke-linecap:round;stroke-linejoin:round;margin:0 auto 16px;display:block">
            <line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/>
            <line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/>
        </svg>
        <div style="font-size:15px;font-weight:600;color:var(--ink-soft);margin-bottom:6px">{{ __('cabinet.assortment_empty') }}</div>
        <div style="font-size:13px;margin-bottom:20px">{{ __('cabinet.assortment_empty_text') }}</div>
        <a href="{{ route('marketplace.assortiment.create') }}" class="btn btn-primary">{{ __('cabinet.add_product') }}</a>
    </div>
    @else
    <div class="table-wrap">
        <table class="max-md:min-w-0">
            <thead>
                <tr>
                    <th class="max-md:px-4">{{ __('cabinet.product') }}</th>
                    <th class="max-md:hidden">{{ __('cabinet.category') }}</th>
                    <th class="text-right max-md:hidden">{{ __('cabinet.price_retail') }}</th>
                    <th class="text-right max-md:hidden">{{ __('rate.showcase') }}</th>
                    <th class="text-right max-md:hidden">{{ __('cabinet.price_partner') }}</th>
                    <th class="max-md:hidden">{{ __('cabinet.status') }}</th>
                    <th class="w-28 max-md:px-4"></th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $item)
                @php
                    $retail    = $item->prices->firstWhere('type', 'retail');
                    $wholesale = $item->prices->firstWhere('type', 'wholesale');
                    $name      = $item->product->translation?->name ?? $item->product->model_number;
                    $catName   = $item->product->category->translations->firstWhere('lang', app()->getLocale())?->name
                                 ?? $item->product->category->translations->first()?->name;
                @endphp
                <tr>
                    <td class="max-md:px-4">
                        <div style="font-weight:600;color:var(--ink);font-size:14px">{{ $name }}</div>
                        <div style="font-family:'JetBrains Mono',monospace;font-size:11px;color:var(--muted);margin-top:2px">{{ $item->product->model_number }}</div>
                        @unless($item->product->is_published)
                        <div class="mt-1 text-xs font-semibold text-orange">{{ __('cabinet.product_hidden') }}</div>
                        @endunless
                        @if($options = \App\Services\Pricing::options($item))
                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                            @foreach($options as $option)<span class="rounded-md bg-blue-soft px-2 py-0.5 text-[11px] font-semibold text-blue-deep">{{ $option }}</span>@endforeach
                        </div>
                        @endif
                        @foreach($item->unitPrices->sortBy('unit.quantity') as $pack)
                        <div class="mt-1 text-xs text-muted">{{ $pack->unit->label() }}: <span class="font-semibold text-ink">{{ \App\Services\Pricing::format($pack->retail) }} {{ strtoupper($retail?->currency) }}</span></div>
                        @endforeach
                        {{-- Phones: the other columns in short --}}
                        <div class="mt-2 flex flex-col items-start gap-1 md:hidden">
                            @if($retail)<div class="font-semibold text-ink">{{ \App\Services\Pricing::format($retail->value) }} {{ strtoupper($retail->currency) }}</div>@endif
                            @if($item->showcase_price)<div class="text-xs text-muted">{{ __('rate.showcase') }}: <span class="font-semibold text-blue">{{ \App\Services\Pricing::format($item->showcase_price) }} {{ __('rate.som') }}</span></div>@endif
                            @if($wholesale)<div class="text-xs text-muted">{{ __('cabinet.price_partner') }}: {{ \App\Services\Pricing::format($wholesale->value) }} {{ strtoupper($wholesale->currency) }}</div>@endif
                            @include('marketplace.assortiment._status')
                        </div>
                    </td>
                    <td class="text-[13px] text-muted max-md:hidden">{{ $catName }}</td>
                    <td class="text-right max-md:hidden">
                        @if($retail)
                        <div style="font-weight:600;color:var(--ink);font-size:14px">{{ number_format($retail->value, 0, '.', ' ') }}</div>
                        <div style="font-family:'JetBrains Mono',monospace;font-size:10px;color:var(--faint);text-transform:uppercase">{{ $retail->currency }}</div>
                        @else
                        <span style="color:var(--faint)">—</span>
                        @endif
                    </td>
                    <td class="whitespace-nowrap text-right max-md:hidden">
                        @if($item->showcase_price)
                        <div class="text-sm font-semibold text-blue">{{ \App\Services\Pricing::format($item->showcase_price) }}</div>
                        <div class="text-[11px] text-muted">{{ __('rate.som') }}</div>
                        @else
                        <span class="text-faint">—</span>
                        @endif
                    </td>
                    <td class="text-right max-md:hidden">
                        @if($wholesale)
                        <div style="font-weight:600;color:var(--ink);font-size:14px">{{ number_format($wholesale->value, 0, '.', ' ') }}</div>
                        <div style="font-family:'JetBrains Mono',monospace;font-size:10px;color:var(--faint);text-transform:uppercase">{{ $wholesale->currency }}</div>
                        @else
                        <span style="color:var(--faint)">—</span>
                        @endif
                    </td>
                    <td class="max-md:hidden">
                        @include('marketplace.assortiment._status')
                    </td>
                    <td class="max-md:px-4 max-md:align-top">
                        <div class="flex justify-end gap-1.5">
                            @if($item->product->is_published && $item->product->versionParameters()->isNotEmpty())
                            <a href="{{ route('marketplace.assortiment.create', ['product' => $item->product_id]) }}" class="action-btn" title="{{ __('cabinet.add_version') }}" aria-label="{{ __('cabinet.add_version') }}: {{ $name }}">
                                <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            </a>
                            @endif
                            <a href="{{ route('marketplace.assortiment.edit', $item) }}" class="action-btn" title="{{ __('cabinet.edit') }}" aria-label="{{ __('cabinet.edit') }}: {{ $name }}">
                                <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            </a>
                            <form method="POST" action="{{ route('marketplace.assortiment.destroy', $item) }}" data-confirm="{{ __('cabinet.remove_confirm', ['name' => $name]) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="action-btn danger" title="{{ __('cabinet.delete') }}" aria-label="{{ __('cabinet.delete') }}: {{ $name }}">
                                    <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif
</div>

@endsection
