@extends('layouts.admin')
@section('title', 'PDF varaqa: '.$product->model_number)

@section('content')
@php $names = ['uz' => "O'zbekcha", 'ru' => 'Русский', 'en' => 'English']; @endphp
<div class="page-header">
  <div>
    <div class="page-title">PDF varaqa: {{ $product->model_number }}</div>
    <div class="page-subtitle">Matnlar mahsulot kartasidan tayyor holda olinadi. Kerakli joyini tahrirlang; bo'sh qoldirilgan maydon yana kartadan to'ldiriladi. Suratlar mahsulot galereyasidan olinadi.</div>
  </div>
  <a href="{{ route('admin.products.edit', $product) }}" class="btn btn-ghost">← Mahsulot</a>
</div>

@if($product->category)
<div class="card mb-4 flex flex-wrap items-center gap-3 p-5">
  <b class="text-sm text-ink">PDF ko'rish (saqlangan matn):</b>
  @foreach($names as $lang => $name)
  <button type="button" class="btn btn-ghost" data-busy="Tayyorlanmoqda…" data-error="Xatolik. Qayta urinib ko'ring"
    data-datasheet="{{ route('products.datasheet', ['category' => $product->category->slug, 'slug' => $product->slug, 'lang' => $lang], false) }}">{{ $name }}</button>
  @endforeach
</div>
@endif

<form method="POST" action="{{ route('admin.products.leaflet.update', $product) }}">
  @csrf @method('PUT')
  @include('admin.ai._generate', ['form' => 'leaflet', 'placeholder' => "Masalan: xususiyatlarni ruscha va o'zbekchaga tarjima qil, kafelar uchun afzalliklarini yoz",
      'facts' => ['model' => $product->model_number, 'category' => $product->category?->translations->firstWhere('lang', 'en')?->name]])

  <div class="mb-4 grid gap-4 xl:grid-cols-3">
    @foreach($names as $lang => $name)
    <div class="card flex flex-col gap-4 p-5">
      <div class="flex items-center justify-between">
        <b class="text-ink">{{ $name }}</b>
        <span class="text-xs {{ in_array($lang, $prepared) ? 'font-semibold text-blue' : 'text-muted' }}">{{ in_array($lang, $prepared) ? 'Tahrirlangan' : 'Avtomatik' }}</span>
      </div>
      @foreach([['description', 'Tavsif', 5, "PDFda 7 qatorgacha ko'rinadi"], ['features', 'Asosiy xususiyatlar', 9, 'Har qatorda bittadan, 9 tagacha'], ['specs', "Texnik ma'lumotlar", 22, "Bo'lim: «# Chop etish». Qator: «Tezlik: 250 mm/s»"]] as [$field, $label, $rows, $hint])
      @php $key = "{$field}_{$lang}"; @endphp
      <div class="form-group">
        <label class="form-label" for="{{ $key }}">{{ $label }}</label>
        <textarea id="{{ $key }}" name="{{ $key }}" rows="{{ $rows }}" maxlength="{{ \App\Http\Controllers\Admin\LeafletController::MAX[$field] }}" class="form-input">{{ old($key, $texts[$lang][$field]) }}</textarea>
        <div class="mt-1 text-[11px] text-muted">{{ $hint }}</div>
        @error($key)<div class="invalid-feedback block">{{ $message }}</div>@enderror
      </div>
      @endforeach
    </div>
    @endforeach
  </div>
  <button type="submit" class="btn btn-primary">Saqlash</button>
</form>
@endsection

@push('scripts')
@vite('resources/js/datasheet.js')
@endpush
