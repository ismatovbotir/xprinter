@extends('layouts.app')
@section('title', $products->count() > 1 ? $products->pluck('model_number')->implode(' vs ') : __('compare.title'))
@section('description', __('compare.sub'))
@section('og_title', ($products->isEmpty() ? __('compare.title') : $products->pluck('model_number')->implode(' vs ')).' — Xprinter.uz')
@section('robots', 'noindex, follow')

@section('content')
<div class="pub-page-header">
  <div class="container">
    <h1>{{ __('compare.title') }}</h1>
    <p>{{ __('compare.sub') }}</p>
  </div>
</div>

<div class="container py-8" data-compare-page data-gone="{{ implode(',', $gone) }}" data-empty="{{ $groups->isEmpty() ? 1 : '' }}">
@if($groups->isEmpty())
  <div class="pub-empty">
    <h2>{{ __('compare.empty_title') }}</h2>
    <p>{{ __('compare.empty_text') }}</p>
    <a href="{{ route('catalog') }}" class="pub-btn pub-btn-primary mt-5">{{ __('compare.to_catalog') }}</a>
  </div>
@else
  @php
    $slugs = $products->pluck('slug')->all();
    $canDiffer = $products->count() > 1;
    $cell = 'border-0 border-b border-solid border-line px-3 py-3 text-left align-top sm:px-4';
    $first = 'sticky left-0 z-10 bg-surface';
  @endphp

  <nav class="mb-6 flex gap-2 overflow-x-auto pb-1" aria-label="{{ __('compare.groups') }}">
    @foreach($groups as $key => $group)
    <a href="{{ $link($all, $key) }}" @if($key === $active) aria-current="page" @endif
       class="shrink-0 whitespace-nowrap rounded-full border border-solid px-4 py-2 text-sm font-bold no-underline {{ $key === $active ? 'border-blue bg-blue text-white' : 'border-line-hi bg-surface text-ink hover:border-blue hover:text-blue' }}">{{ $group['category']->name() }} ({{ $group['products']->count() }})</a>
    @endforeach
  </nav>

  <div class="group/cmp">
    <div class="mb-4 flex flex-wrap items-center gap-x-6 gap-y-3">
      @if($canDiffer)
      <label class="inline-flex cursor-pointer items-center gap-2.5 text-sm font-semibold text-ink">
        <input type="checkbox" role="switch" id="cmp-diff" class="peer sr-only" autocomplete="off">
        <span class="relative h-6 w-11 shrink-0 rounded-full bg-line-hi transition-colors after:absolute after:left-0.5 after:top-0.5 after:size-5 after:rounded-full after:bg-surface after:transition-transform after:content-[''] peer-checked:bg-blue peer-checked:after:translate-x-5 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-blue" aria-hidden="true"></span>
        {{ __('compare.only_diff') }}
      </label>
      @endif
      <button type="button" data-compare-share data-done="{{ __('compare.copied') }}" class="pub-btn pub-btn-ghost pub-btn-sm">{{ __('compare.share') }}</button>
      @if($others->isNotEmpty())
      <select data-compare-add data-group="{{ $active }}" data-models="{{ implode(',', $slugs) }}" data-all="{{ implode(',', $all) }}" aria-label="{{ __('compare.add_model') }}" autocomplete="off"
              class="max-w-full rounded-full border border-solid border-line-hi bg-surface px-4 py-2 font-sans text-sm font-semibold text-ink sm:ml-auto">
        <option value="">+ {{ __('compare.add_model') }}</option>
        @foreach($others as $name => $models)
        <optgroup label="{{ $name }}">
          @foreach($models as $model)<option value="{{ $model->slug }}">{{ $model->model_number }}</option>@endforeach
        </optgroup>
        @endforeach
      </select>
      @endif
    </div>

    @unless($canDiffer)
    <p class="mb-4 mt-0 rounded-xl bg-bg-blue px-5 py-3 text-sm text-ink">{{ __('compare.need_two') }}</p>
    @endunless

    <div class="overflow-x-auto rounded-2xl border border-solid border-line" tabindex="0" role="region" aria-label="{{ __('compare.title') }}">
      <table class="w-full border-separate border-spacing-0 text-sm text-ink">
        <thead>
          <tr>
            <td class="{{ $cell }} {{ $first }} w-32 min-w-32 sm:w-56 sm:min-w-56"></td>
            @foreach($products as $product)
            @php
              $trans = $product->translations->firstWhere('lang', app()->getLocale()) ?? $product->translations->firstWhere('lang', 'uz');
              $url = route('products.show', [$product->category->slug, $product->slug]);
              $rest = array_values(array_diff($slugs, [$product->slug]));
              $restAll = array_values(array_diff($all, [$product->slug]));
              $price = $prices[$product->id] ?? null;
            @endphp
            <th scope="col" class="{{ $cell }} min-w-44 font-normal">
              <div class="flex justify-end">
                <a href="{{ $restAll ? $link($restAll, $active) : route('compare') }}" data-compare-sync="{{ implode(',', $rest) }}" data-group="{{ $active }}"
                   aria-label="{{ __('compare.remove', ['model' => $product->model_number]) }}" class="grid size-8 place-items-center rounded-full text-lg leading-none text-muted no-underline hover:bg-bg-soft hover:text-ink">×</a>
              </div>
              <a href="{{ $url }}" class="block text-ink no-underline hover:text-blue">
                <span class="mb-3 grid h-32 place-items-center">
                @if($product->photo)
                  <img src="{{ Storage::disk('public')->url($product->photo) }}" alt="" width="160" height="128" class="max-h-32 w-auto max-w-full object-contain" decoding="async">
                @else
                  <svg viewBox="0 0 24 24" class="size-14 fill-none stroke-line-hi" stroke-width="1.2" aria-hidden="true"><rect x="4" y="7" width="16" height="12" rx="1"/><path d="M7 7V4h10v3M8 11h8M8 14h8"/></svg>
                @endif
                </span>
                <span class="block text-base font-extrabold">{{ $product->model_number }}</span>
                @if($trans && $trans->name !== $product->model_number)<span class="mt-1 block text-[13px] leading-snug text-muted">{{ $trans->name }}</span>@endif
              </a>
              @if($price['from'] ?? null)<div class="mt-2 font-bold">{{ __('front.price_from', ['price' => \App\Services\Pricing::format($price['from'])]) }}</div>@endif
              @if($price)<div class="mt-0.5 text-[13px] text-muted">{{ __('offers.dealers_count', ['count' => $price['dealers']]) }}</div>@endif
              <a href="{{ $url }}#lead" class="pub-btn pub-btn-primary pub-btn-sm mt-3">{{ __('leads.request') }}</a>
            </th>
            @endforeach
          </tr>
        </thead>
        @foreach($sections as $section)
        {{-- A section where every row is the same disappears together with its rows. --}}
        <tbody @class(['group-has-[#cmp-diff:checked]/cmp:hidden' => collect($section['rows'])->every('same')])>
          <tr>
            <th scope="colgroup" class="sticky left-0 z-10 border-0 border-b border-solid border-line bg-bg-soft px-3 py-2.5 text-left text-[13px] font-bold text-ink sm:px-4">{{ $section['title'] }}</th>
            {{-- The model names again: the top of a long table is out of sight here. --}}
            @foreach($products as $product)
            <td class="border-0 border-b border-solid border-line bg-bg-soft px-3 py-2.5 text-[13px] font-bold text-blue-deep sm:px-4" aria-hidden="true">{{ $product->model_number }}</td>
            @endforeach
          </tr>
          @foreach($section['rows'] as $row)
          <tr @class(['group-has-[#cmp-diff:checked]/cmp:hidden' => $row['same']])>
            <th scope="row" class="{{ $cell }} {{ $first }} break-words text-[13px] font-semibold text-muted">@if($row['parameter'])<x-picture :of="$row['parameter']" class="mr-1.5 hidden size-4 align-[-3px] text-blue sm:inline-block" />@endif{{ $row['name'] }}</th>
            @foreach($row['values'] as $value)
            <td @class([$cell, 'break-words', 'bg-bg-blue font-semibold' => $row['differs'] && $value !== null, 'text-faint' => $value === null])>{{ $value ?? '—' }}</td>
            @endforeach
          </tr>
          @endforeach
        </tbody>
        @endforeach
      </table>
    </div>
    @if($canDiffer)<p class="mb-0 mt-3 text-[13px] text-muted">{{ __('compare.legend') }}</p>@endif
  </div>
@endif
</div>
@endsection
