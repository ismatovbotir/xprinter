@extends('layouts.admin')
@section('title', isset($product) ? 'Mahsulotni tahrirlash' : 'Yangi mahsulot')

@section('content')

<div class="page-header">
  <div>
    <div class="page-title">{{ isset($product) ? 'Mahsulotni tahrirlash' : 'Yangi mahsulot' }}</div>
    <div class="page-subtitle">{{ isset($product) ? $product->model_number : "Yangi mahsulot qo'shish" }}</div>
  </div>
  <div class="flex gap-2">
  @isset($product)<a href="{{ route('admin.products.leaflet.edit', $product) }}" class="btn btn-ghost">PDF varaqa</a>@endisset
  <a href="{{ route('admin.products.index') }}" class="btn btn-ghost">
    <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"/></svg>
    Orqaga
  </a>
  </div>
</div>

@isset($partRequest)
<div class="alert mb-4 border border-line bg-bg-blue text-sm text-ink">
  <b>{{ $partRequest->company?->displayName() ?? 'Xprinter vakili' }}</b> taklif qilgan qism. Artikul, uch tildagi nom va mos printerlarni tekshiring: "Saqlash" uni katalogda e'lon qiladi.
  @if($partRequest->price_retail) Diler narxi: {{ \App\Services\Pricing::format($partRequest->price_retail) }} {{ strtoupper($partRequest->currency) }}.@endif
</div>
@endisset

<livewire:admin.product-form :part-request-id="$partRequest->id ?? null" :product="$product ?? null" :category-id="(string) (request()->integer('category') ?: '')"
  :fits="array_filter([(string) (request()->integer('printer') ?: '')])" />

@endsection
