@props(['company'])
{{-- Company logo, or the first letters of its name. The size comes from the caller: class="size-12". --}}
@if($company->logo)
<img src="{{ $company->logoUrl() }}" alt="" loading="lazy" {{ $attributes->class('shrink-0 rounded-xl border border-solid border-line bg-white object-contain p-1') }}>
@else
<span aria-hidden="true" {{ $attributes->class('grid shrink-0 place-items-center rounded-xl bg-bg-blue font-mono text-[15px] font-semibold tracking-wider text-blue-deep') }}>{{ mb_strtoupper(mb_substr($company->displayName(), 0, 2)) }}</span>
@endif
