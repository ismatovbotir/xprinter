@extends('layouts.admin')
@section('title', 'Ehtiyot qismlar')

@section('content')

<div class="page-header">
  <div>
    <div class="page-title">Ehtiyot qismlar va qo'shimcha qurilmalar</div>
    <div class="page-subtitle">Jami {{ $parts->count() }} ta. Bo'limni tanlab qo'shing, so'ng qaysi printerlarga mosligini belgilang: qism o'sha printerlar sahifasida ko'rinadi.</div>
  </div>
</div>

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
          <td class="text-ink">{{ $part->translations->firstWhere('lang', 'uz')?->name ?? '—' }}</td>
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
