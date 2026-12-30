@extends('layouts.app')
@php
    $locale  = app()->getLocale();
    $catName = $activeCategory
        ? ($activeCategory->translations->firstWhere('lang', $locale)?->name ?? $activeCategory->slug)
        : null;

    $isPart    = (bool) $activeCategory?->isPart();
    // "80 mm series" says little in search results: name the main section too.
    $parentName = $activeCategory?->parent?->translations->firstWhere('lang', $locale)?->name;
    $fullName  = $catName && $parentName ? "{$parentName}: {$catName}" : $catName;
    $metaTitle = __($isPart ? 'meta.parts_title' : 'meta.category_title', ['name' => $fullName ?? __('meta.printers')])
        .($products->currentPage() > 1 ? ' ('.$products->currentPage().')' : '');
    $metaDesc  = $catName ? __('meta.category', ['name' => $fullName]) : __('meta.catalog');
    if ($isPart) {
        $metaDesc = "{$catName}. ".__('front.parts_sub');
    }
    $metaKeys  = $catName ? __('meta.keywords_for', ['name' => $catName]) : __('meta.keywords');
    $ogTitle   = $metaTitle . ' — Xprinter.uz';
@endphp
@section('title',          $metaTitle)
@section('description',    $metaDesc)
@section('keywords',       $metaKeys)
@section('og_title',       $ogTitle)
@section('og_description', $metaDesc)
@if($products->isEmpty())
@section('robots', 'noindex, follow')
@endif

@push('schema')
@php
    $breadcrumbs = [
        ['@type'=>'ListItem','position'=>1,'name'=>__('meta.home'),'item'=>url('/')],
        ['@type'=>'ListItem','position'=>2,'name'=>__('nav.catalog'),'item'=>route('catalog')],
    ];
    if ($activeCategory) {
        $breadcrumbs[] = ['@type'=>'ListItem','position'=>3,'name'=>$catName,'item'=>\App\Support\Seo::canonical()];
    }

    $itemList = $products->map(fn($p) => [
        '@type' => 'ListItem',
        'url'   => route('products.show', [$p->category->slug ?? 'catalog', $p->slug]),
        'name'  => ($p->translations->firstWhere('lang', $locale)
                 ?? $p->translations->firstWhere('lang', 'uz'))?->name ?? $p->model_number,
    ])->values()->all();
@endphp
<script type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@type'=>'BreadcrumbList','itemListElement'=>$breadcrumbs], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
@if(count($itemList))
<script type="application/ld+json">{!! json_encode(['@context'=>'https://schema.org','@type'=>'ItemList','name'=>$catName ?? __('nav.catalog'),'itemListElement'=>$itemList], JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) !!}</script>
@endif
@endpush

@section('content')

<div class="pub-page-header">
  <div class="container">
    <h1>{{ $activeCategory ? $catName : __('catalog.title') }}</h1>
    <p>{{ __($isPart ? 'front.parts_sub' : 'catalog.sub') }}</p>
  </div>
</div>

<div class="container">
  <div class="cat-layout">

    {{-- Sidebar --}}
    <aside class="cat-sidebar">
      <form method="GET" action="{{ $activeCategory ? route('catalog.category', $activeCategory->slug) : route('catalog') }}" role="search">
        <div class="cat-search">
          <label for="cat-search-input" class="sr-only">{{ __('catalog.search_label') }}</label>
          <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
          <input type="search" id="cat-search-input" name="search" value="{{ $search }}"
                 placeholder="{{ __('catalog.search_placeholder') }}" enterkeyhint="search" autocomplete="off">
        </div>

        @if(($printers ?? collect())->isNotEmpty())
        <div class="mb-6">
          <label for="cat-printer" class="cat-sidebar-title block">{{ __('part_flow.my_printer') }}</label>
          <select id="cat-printer" name="printer" onchange="this.form.submit()" class="w-full rounded-xl border border-solid border-line-hi bg-surface px-3 py-2.5 font-sans text-sm text-ink">
            <option value="">{{ __('part_flow.any_printer') }}</option>
            @foreach($printers as $item)<option value="{{ $item->slug }}" @selected($printer?->id === $item->id)>{{ $item->model_number }}</option>@endforeach
          </select>
        </div>
        @endif

        {{-- Yes/no parameters and lists with one choice stay open; longer lists fold, unless something is ticked. --}}
        @php [$lists, $single] = ($features ?? collect())->groupBy('parameter.id')->partition(fn ($g) => $g->count() > 1); @endphp
        @if($single->isNotEmpty())
        <fieldset class="cat-sort">
          <legend class="cat-sidebar-title">{{ __('front.features') }}</legend>
          @foreach($single->flatten(1) as $feature)
          @include('catalog._filter', ['icon' => true])
          @endforeach
        </fieldset>
        @endif
        @foreach($lists as $group)
        <details class="border-0 border-b border-solid border-line" @if($group->contains('active', true)) open @endif>
          <summary class="flex min-h-11 cursor-pointer items-center gap-2 text-[13px] font-semibold text-ink">
            <x-picture :of="$group[0]['parameter']" class="size-4 shrink-0 text-blue" />{{ $group[0]['parameter']->name() }}
            @if($ticked = $group->where('active', true)->count())<span class="rounded-full bg-blue px-2 py-px font-mono text-[11px] text-surface">{{ $ticked }}</span>@endif
            <svg viewBox="0 0 24 24" class="ml-auto size-4 fill-none stroke-current stroke-2 text-muted in-open:rotate-180" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
          </summary>
          <div class="pb-3" role="group" aria-label="{{ $group[0]['parameter']->name() }}">
            @foreach($group as $feature)
            @include('catalog._filter', ['icon' => false])
            @endforeach
          </div>
        </details>
        @endforeach

        <fieldset class="cat-sort">
          <legend class="cat-sidebar-title">{{ __('catalog.sort') }}</legend>
          @foreach(['stock' => __('front.sort_stock'), 'price' => __('front.sort_price'), 'newest' => __('catalog.sort_newest'), 'name' => __('catalog.sort_name'), 'model' => __('catalog.sort_model')] as $val => $label)
          <label class="cat-sort-option {{ $sort === $val ? 'active' : '' }}">
            <input type="radio" name="sort" value="{{ $val }}" {{ $sort === $val ? 'checked' : '' }} onchange="this.form.submit()">
            {{ $label }}
          </label>
          @endforeach
        </fieldset>
      </form>

      <nav aria-label="{{ __('catalog.categories') }}">
        <div class="cat-sidebar-title">{{ __('catalog.categories') }}</div>
        <div class="cat-filter-list">
          <a href="{{ route('catalog') }}"
             class="cat-filter-link {{ !$activeCategory ? 'active' : '' }}"
             @if(!$activeCategory) aria-current="page" @endif>
            {{ __('common.all') }}
            <span class="count">{{ \App\Models\Product::published()->count() }}</span>
          </a>

          @php $activeRootId = $activeCategory?->parent_id ?? $activeCategory?->id; @endphp
          @foreach($categories->filter(fn ($c) => $c->products_count > 0 || $c->isPart()) as $cat)
          <a href="{{ route('catalog.category', $cat->slug) }}"
             class="cat-filter-link {{ $activeCategory?->id === $cat->id ? 'active' : '' }}"
             @if($activeCategory?->id === $cat->id) aria-current="page" @endif>
            <x-picture :of="$cat" icon-first class="mr-1.5 inline-block size-4 align-[-3px]" />{{ $cat->name($locale) }}
            @if($cat->products_count)<span class="count">{{ $cat->products_count }}</span>@endif
          </a>
            @if($activeRootId === $cat->id)
              @foreach($cat->children->filter(fn ($c) => $c->products_count > 0 || $cat->isPart()) as $child)
              <a href="{{ route('catalog.category', $child->slug) }}"
                 class="cat-filter-link cat-filter-sub {{ $activeCategory?->id === $child->id ? 'active' : '' }}"
                 @if($activeCategory?->id === $child->id) aria-current="page" @endif>
                <x-picture :of="$child" icon-first class="mr-1.5 inline-block size-4 align-[-3px]" />{{ $child->name($locale) }}
                @if($child->products_count)<span class="count">{{ $child->products_count }}</span>@endif
              </a>
              @endforeach
            @endif
          @endforeach
        </div>
      </nav>
    </aside>

    {{-- Main --}}
    <div>
      @if($search || $activeCategory)
      <div class="cat-results-bar">
        <div class="cat-results-count" aria-live="polite">
          @if($search){{ __('catalog.results_for', ['q' => $search]) }} — @endif
          @if($activeCategory){{ $catName }} — @endif
          <strong>{{ __('catalog.found', ['count' => $products->total()]) }}</strong>
        </div>
        @if($search)
        <a href="{{ $activeCategory ? route('catalog.category', $activeCategory->slug) : route('catalog') }}" class="cat-clear">{{ __('catalog.clear') }}</a>
        @endif
      </div>
      @endif

      @if($products->isEmpty())
      <div class="pub-empty">
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="7" width="18" height="12" rx="1"/><path d="M7 7V4h10v3"/></svg>
        @if($isPart && ! $search)
        <h2>{{ __('front.parts_empty_title') }}</h2>
        <p>{{ __('front.parts_empty_text') }}</p>
        <a href="{{ route('partners.index') }}#lead" class="pub-btn pub-btn-primary mt-5">{{ __('front.parts_empty_cta') }}</a>
        @else
        <h2>{{ __('catalog.empty_title') }}</h2>
        <p>{{ __('catalog.empty_text') }}</p>
        @endif
      </div>
      @else
      <div class="prod-grid">
        @foreach($products as $product)
        @include('catalog._mini-card', ['rel' => $product, 'summary' => $priceSummaries[$product->id] ?? null, 'heading' => 'h2', 'eager' => $loop->index < 3])
        @endforeach
      </div>

      @if($products->hasPages())
      <div class="pub-pagination">
        {{ $products->links() }}
      </div>
      @endif
      @endif
    </div>

  </div>
</div>

@endsection
