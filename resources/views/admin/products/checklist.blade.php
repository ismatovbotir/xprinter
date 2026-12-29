@extends('layouts.admin')
@section('title', 'Kontent nazorati')

@php
  $labels = ['photo' => 'Suratlar', 'specs' => 'Xususiyatlar', 'parameters' => 'Parametrlar', 'driver' => 'Drayver', 'text' => "O'z matni"];
  $hints = [
    'photo' => 'Kamida '.\App\Livewire\Admin\ProductForm::MIN_PHOTOS.' ta haqiqiy surat',
    'specs' => 'Zavod jadvali, kamida '.\App\Services\ContentChecklist::MIN_SPECS.' qator',
    'parameters' => "Kategoriya parametrlari to'ldirilgan",
    'driver' => 'Shu turdagi printer uchun fayl yuklangan',
    'text' => "Avtomatik emas, shu model uchun yozilgan tavsif",
  ];
  $keep = array_filter(['category_id' => $category?->id, 'status' => $status === 'done' ? null : $status]);
@endphp

@section('content')
<div class="page-header">
  <div>
    <h1 class="page-title">Kontent nazorati</h1>
    <div class="page-subtitle">Tayyor: {{ $done }} / {{ $total }} ta model. Belgini bosing: model kerakli bo'limda ochiladi.</div>
  </div>
</div>

<div class="mb-5 h-2 overflow-hidden rounded-full bg-blue-soft" role="progressbar" aria-label="Tayyor modellar" aria-valuemin="0" aria-valuemax="{{ $total }}" aria-valuenow="{{ $done }}">
  <svg class="block h-full w-full" viewBox="0 0 100 1" preserveAspectRatio="none" aria-hidden="true"><rect width="{{ $total ? round($done / $total * 100, 1) : 0 }}" height="1" class="fill-blue"/></svg>
</div>

<div class="mb-5 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-5">
  @foreach($labels as $key => $label)
  <a href="{{ route('admin.checklist', $keep + ($check === $key ? [] : ['check' => $key])) }}" @if($check === $key) aria-current="true" @endif
     @class(['rounded-2xl border border-solid p-4 no-underline', 'border-blue bg-bg-blue' => $check === $key, 'border-line bg-surface hover:border-blue' => $check !== $key])>
    <span class="block text-[13px] font-semibold text-ink">{{ $label }}</span>
    <span class="mt-1 block font-mono text-2xl font-bold {{ $counts[$key] ? 'text-ink' : 'text-green' }}">{{ $counts[$key] ?: '✓' }}</span>
    <span class="mt-1 block text-xs text-muted">{{ $hints[$key] }}</span>
  </a>
  @endforeach
</div>

<form method="GET" action="{{ route('admin.checklist') }}" class="filter-bar">
  @if($check)<input type="hidden" name="check" value="{{ $check }}">@endif
  <select name="category_id" class="filter-select" onchange="this.form.submit()" aria-label="Kategoriya">
    <option value="">Barcha kategoriyalar</option>
    @foreach($categories as $cat)<option value="{{ $cat->id }}" @selected($category?->id === $cat->id)>{{ $cat->name('uz') }}</option>@endforeach
  </select>
  <select name="status" class="filter-select" onchange="this.form.submit()" aria-label="Holati">
    <option value="">Barcha holatlar</option>
    <option value="published" @selected($status === 'published')>Chop etilgan</option>
    <option value="draft" @selected($status === 'draft')>Qoralama</option>
    <option value="done" @selected($status === 'done')>Hammasi tayyor</option>
  </select>
  @if($check || $category || $status)<a href="{{ route('admin.checklist') }}" class="btn btn-ghost">Tozalash</a>@endif
</form>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Model</th>@foreach($labels as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
      <tbody>
        @forelse($models as $row)
        @php $product = $row['product']; @endphp
        <tr>
          <td>
            <a href="{{ route('admin.products.edit', $product) }}" class="font-mono text-[13px] font-bold text-ink no-underline hover:text-blue">{{ $product->model_number }}</a>
            <span class="mt-0.5 block text-xs text-muted">{{ $product->category?->name('uz') }}{{ $product->is_published ? '' : ' · qoralama' }}</span>
          </td>
          @foreach(\App\Services\ContentChecklist::CHECKS as $key => $tab)
          <td>
            @if(isset($row['missing'][$key]))
            <a href="{{ $tab ? route('admin.products.edit', ['product' => $product, 'tab' => $tab]) : route('admin.drivers.index') }}"
               class="inline-block max-w-44 rounded-lg bg-bg-blue px-2.5 py-1.5 text-xs font-semibold text-blue-deep no-underline hover:underline">{{ $row['missing'][$key] }}</a>
            @else
            <span class="font-bold text-green" role="img" aria-label="Tayyor">✓</span>
            @endif
          </td>
          @endforeach
        </tr>
        @empty
        <tr><td colspan="6" class="px-5! py-12! text-center text-muted">{{ $status === 'done' ? "Hali to'liq tayyor model yo'q" : 'Bu yerda kamchilik topilmadi' }}</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @if($models->hasPages())<div class="table-footer">{{ $models->links() }}</div>@endif
</div>
@endsection
