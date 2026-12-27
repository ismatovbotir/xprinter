{{-- Platform and company USD rates in the cabinet header. $class: visibility per screen size. --}}
@php
    $own = $company->rate;
    $fmt = fn ($v) => \App\Services\Pricing::format($v);
    $global = \App\Services\Pricing::usdRate();
    $ownActive = (bool) $own?->isActive();
    $canEdit = auth()->user()->isOwner();
@endphp
<div class="{{ $class }} flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted">
    <span class="whitespace-nowrap">{{ __('rate.global') }}:
        <strong class="font-mono {{ $own ? 'font-medium' : 'text-ink' }}">{{ $global ? $fmt($global) : __('rate.not_set') }}</strong></span>
    <{{ $canEdit ? 'a' : 'span' }} @if($canEdit) href="{{ route('marketplace.rate.edit') }}" @endif class="whitespace-nowrap text-muted no-underline">{{ __('rate.own') }}:
        @if($ownActive)
        <strong class="font-mono text-ink">{{ $fmt($own->rate) }}</strong>
        <span>{{ __('rate.until', ['date' => $own->expires_at->timezone(\App\Services\PageViews::TIMEZONE)->format('d.m H:i')]) }}</span>
        @elseif($own)
        {{-- Expired and not renewed: shown empty until the owner enters a rate. --}}
        <strong class="text-[#b42318]" title="{{ __('rate.expired') }}">—</strong>
        @else
        <strong class="{{ $canEdit ? 'text-blue' : '' }} font-medium">{{ __('rate.not_set') }}</strong>
        @endif
    </{{ $canEdit ? 'a' : 'span' }}>
</div>
