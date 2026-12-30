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

@error('ids')<p class="mb-3 text-sm font-semibold text-red" role="alert">{{ $message }}</p>@enderror

@if($models->count())
<form method="POST" id="bulk" action="{{ route('admin.checklist.publish', $keep + array_filter(['check' => $check, 'status' => $status])) }}" data-confirm="Davom etasizmi?"
      class="mb-4 flex flex-wrap items-center gap-x-5 gap-y-3 rounded-2xl border border-solid border-line bg-surface px-4 py-3">
  @csrf @method('PATCH')
  <input type="hidden" name="published" value="1">
  <label class="flex cursor-pointer items-center gap-2 text-sm text-ink-soft"><input type="checkbox" class="size-4 accent-blue" autocomplete="off" data-bulk-page> Shu sahifadagi {{ $models->count() }} ta</label>
  @if($models->hasPages())
  <label class="flex cursor-pointer items-center gap-2 text-sm text-ink-soft"><input type="checkbox" name="all" value="1" class="size-4 accent-blue" autocomplete="off" data-bulk-all="{{ $models->total() }}"> Ro'yxatdagi barcha {{ $models->total() }} ta</label>
  @endif
  <span class="text-sm text-muted" aria-live="polite">Tanlandi: <b class="font-mono text-ink" data-bulk-count>0</b></span>
  <span class="flex flex-wrap gap-2 sm:ml-auto">
    <button type="submit" class="btn btn-primary disabled:cursor-not-allowed disabled:opacity-50" data-bulk="1" disabled>Saytda chop etish</button>
    <button type="submit" class="btn btn-ghost disabled:cursor-not-allowed disabled:opacity-50" data-bulk="0" disabled>Yashirish</button>
  </span>
</form>
@endif

<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr><th class="w-10"><span class="sr-only">Tanlash</span></th><th class="min-w-40">Model</th>@foreach($labels as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
      <tbody>
        @forelse($models as $row)
        @php $product = $row['product']; @endphp
        <tr>
          <td class="pr-0!"><label class="flex size-8 cursor-pointer items-center justify-center"><input type="checkbox" form="bulk" name="ids[]" value="{{ $product->id }}" class="size-4 accent-blue" autocomplete="off" aria-label="{{ $product->model_number }} ni tanlash"></label></td>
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
        <tr><td colspan="7" class="px-5! py-12! text-center text-muted">{{ $status === 'done' ? "Hali to'liq tayyor model yo'q" : ($status && ! $check ? 'Model topilmadi' : 'Bu yerda kamchilik topilmadi') }}</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>
  @if($models->hasPages())<div class="table-footer">{{ $models->links() }}</div>@endif
</div>

@if($models->count())
<script>
  (() => {
    const form = document.getElementById('bulk');
    const rows = [...document.querySelectorAll('input[name="ids[]"]')];
    const page = form.querySelector('[data-bulk-page]');
    const all = form.querySelector('[data-bulk-all]');
    const buttons = [...form.querySelectorAll('[data-bulk]')];
    let count = 0;
    const refresh = () => {
      const ticked = rows.filter((r) => r.checked).length;
      count = all?.checked ? Number(all.dataset.bulkAll) : ticked;
      page.checked = ticked === rows.length;
      page.indeterminate = ticked > 0 && ticked < rows.length;
      form.querySelector('[data-bulk-count]').textContent = count;
      buttons.forEach((b) => { b.disabled = count === 0; });
    };
    rows.forEach((r) => r.addEventListener('change', () => { if (all) all.checked = false; refresh(); }));
    page.addEventListener('change', () => { if (all) all.checked = false; rows.forEach((r) => { r.checked = page.checked; }); refresh(); });
    all?.addEventListener('change', () => { rows.forEach((r) => { r.checked = all.checked; }); refresh(); });
    buttons.forEach((b) => b.addEventListener('click', () => {
      form.elements.published.value = b.dataset.bulk;
      form.dataset.confirmOk = b.textContent.trim();
      form.dataset.confirm = b.dataset.bulk === '1'
        ? `${count} ta model saytda ko'rinadi, kamchiligi borlari ham. Davom etasizmi?`
        : `${count} ta model saytdan yashiriladi. Davom etasizmi?`;
    }));
  })();
</script>
@endif
@endsection
