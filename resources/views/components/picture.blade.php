{{-- Picture of a category or parameter. An own image wins; with icon-first (category lists) the image is only for the large tile. --}}
@props(['of', 'iconFirst' => false])
@php $svg = \App\Support\Icons::svg($of?->icon); @endphp
@if($of?->image && ! ($iconFirst && $svg))
<img src="{{ $of->imageUrl() }}" alt="" loading="lazy" decoding="async" {{ $attributes->class('object-contain') }}>
@elseif($svg)
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes }}>{!! $svg !!}</svg>
@endif
