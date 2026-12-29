{{-- In stock or not, and how many. Expects $item (CompanyProduct). --}}
<span @class(['inline-flex items-center gap-1.5 whitespace-nowrap rounded-full px-2.5 py-0.5 text-[11px] font-semibold', 'bg-green/15 text-[#1B5E20]' => $item->is_available, 'bg-bg-soft text-muted' => ! $item->is_available])>
    <span @class(['size-1.5 rounded-full', 'bg-green' => $item->is_available, 'bg-faint' => ! $item->is_available])></span>
    {{ __($item->is_available ? 'cabinet.available' : 'cabinet.unavailable') }}
</span>
@if($item->quantity !== null)
<div class="mt-0.5 font-mono text-[11px] text-faint">{{ __('cabinet.pieces', ['count' => $item->quantity]) }}</div>
@endif
