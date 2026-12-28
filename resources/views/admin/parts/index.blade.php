@extends('layouts.admin')
@section('title', 'Ehtiyot qismlar')

@section('content')

<div class="page-header">
  <div>
    <div class="page-title">Ehtiyot qismlar va qo'shimcha qurilmalar</div>
    <div class="page-subtitle">Jami {{ $parts->count() }} ta. Bo'limni tanlab qo'shing, so'ng qaysi printerlarga mosligini belgilang: qism o'sha printerlar sahifasida ko'rinadi.</div>
  </div>
</div>

@if($errors->any())<div class="alert alert-danger mb-4">{{ $errors->first() }}</div>@endif

@if($requests->isNotEmpty())
<div class="card mb-5">
  <div class="card-header"><div class="card-title">Tekshiruv kutmoqda: {{ $requests->count() }}</div></div>
  @foreach($requests as $item)
  <div class="flex flex-wrap items-center gap-4 border-b border-line p-5 last:border-b-0">
    <img src="{{ Storage::disk('public')->url($item->photo) }}" alt="" class="size-16 shrink-0 rounded-lg border border-line object-contain">
    <div class="min-w-0 flex-1 basis-60">
      <div class="font-semibold text-ink">{{ $item->name }} @if($item->article)<span class="font-mono text-xs text-muted">{{ $item->article }}</span>@endif</div>
      <div class="text-[13px] text-muted">{{ $item->category->name('uz') }} · {{ $item->company?->displayName() ?? 'Xprinter vakili' }} · {{ $item->created_at->format('d.m.Y') }}</div>
      <div class="text-[13px] text-ink-soft">Mos: {{ $item->printers()->take(6)->pluck('model_number')->implode(', ') }}@if(count($item->printer_ids) > 6) va yana {{ count($item->printer_ids) - 6 }} ta @endif</div>
    </div>
    <a href="{{ route('admin.parts.review', $item) }}" class="btn btn-primary">Tekshirib qo'shish</a>
    <details class="basis-full sm:basis-auto">
      <summary class="cursor-pointer text-[13px] font-semibold text-red">Rad etish</summary>
      <form method="POST" action="{{ route('admin.parts.reject', $item) }}" class="mt-2 flex gap-2">
        @csrf @method('PATCH')
        <input type="text" name="reason" required maxlength="500" class="form-input" placeholder="Sababi (muallif ko'radi)" aria-label="Rad etish sababi">
        <button type="submit" class="btn btn-ghost">Yuborish</button>
      </form>
    </details>
  </div>
  @endforeach
</div>
@endif

@foreach($roots as $root)
@php $rootParts = $parts->whereIn('category_id', [$root->id, ...$root->children->pluck('id')]); @endphp
<div class="card mb-5">
  <div class="card-header">
    <div class="card-title">{{ $root->name('uz') }}</div>
    <a href="{{ route('admin.categories.create') }}" class="text-xs font-semibold text-blue">Yangi bo'lim</a>
  </div>

  <div class="flex flex-wrap gap-2 border-b border-line p-5">
    @foreach($root->children as $child)
    <a href="{{ route('admin.products.create', ['category' => $child->id]) }}"
       class="inline-flex items-center gap-2 rounded-lg border border-line bg-bg-soft px-3 py-2 text-[13px] font-semibold text-ink no-underline hover:border-blue hover:text-blue">
      <span class="text-blue" aria-hidden="true">+</span> {{ $child->name('uz') }}
      <span class="text-xs font-normal text-muted">{{ $parts->where('category_id', $child->id)->count() }} ta</span>
    </a>
    @endforeach
  </div>

  @if($rootParts->isEmpty())
  <div class="p-5 text-sm text-muted">Hali qo'shilmagan. Yuqoridagi bo'limlardan birini bosing. Saytda bu bo'limda "So'rov yuborish" tugmasi ko'rinadi.</div>
  @else
  <div class="table-wrap">
    <table>
      <thead><tr><th>Model</th><th>Nomi</th><th>Bo'lim</th><th>Mos printerlar</th><th>Dilerlar</th><th></th></tr></thead>
      <tbody>
        @foreach($rootParts as $part)
        <tr>
          <td class="font-mono text-xs font-bold text-ink">{{ $part->model_number }}</td>
          <td class="text-ink">{{ $part->translations->firstWhere('lang', 'uz')?->name ?? '—' }} @unless($part->is_published)<span class="rounded-md bg-bg-soft px-2 py-0.5 text-xs font-semibold text-muted">Qoralama</span>@endunless</td>
          <td class="text-[13px] text-muted">{{ $part->category->name('uz') }}</td>
          <td class="text-[13px]">
            @if($part->fits->isEmpty())
            <span class="font-semibold text-orange">Belgilanmagan</span>
            @else
            {{ $part->fits->take(4)->pluck('model_number')->implode(', ') }}@if($part->fits->count() > 4) <span class="text-muted">va yana {{ $part->fits->count() - 4 }} ta</span>@endif
            @endif
          </td>
          <td class="tabular-nums">{{ $part->dealers_count }}</td>
          <td><a href="{{ route('admin.products.edit', $part) }}" class="btn btn-ghost">Tahrirlash</a></td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @endif
</div>
@endforeach

@endsection
