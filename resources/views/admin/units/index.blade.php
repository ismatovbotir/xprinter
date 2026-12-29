@extends('layouts.admin')
@section('title', "O'lchov birliklari")

@section('content')
<div class="page-header">
  <div>
    <h1 class="page-title">O'lchov birliklari</h1>
    <div class="page-subtitle">Har bir printer va ehtiyot qismda dona bor. Boshqa birliklarni shu yerda yarating, dona sonini mahsulot sahifasida kiriting.</div>
  </div>
  <a href="{{ route('admin.units.create') }}" class="btn btn-primary">
    <svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>
    Birlik qo'shish
  </a>
</div>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr><th>O'zbekcha</th><th>Ruscha</th><th>English</th><th>Mahsulotlar</th><th></th></tr></thead>
      <tbody>
        <tr>
          <td class="font-semibold text-ink">Dona <span class="ml-1 text-xs font-normal text-muted">asosiy</span></td>
          <td>Штука</td><td>Piece</td><td>Hammasi</td><td></td>
        </tr>
        @foreach($units as $unit)
        <tr>
          <td class="font-semibold text-ink">{{ $unit->name('uz') }}</td>
          <td>{{ $unit->name('ru') }}</td>
          <td>{{ $unit->name('en') }}</td>
          <td class="tabular-nums">{{ $unit->product_units_count }}</td>
          <td>
            <div class="actions-cell">
              <a href="{{ route('admin.units.edit', $unit) }}" class="action-btn" title="Tahrirlash" aria-label="Tahrirlash: {{ $unit->name('uz') }}">
                <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4z"/></svg>
              </a>
              @unless($unit->product_units_count)
              <form method="POST" action="{{ route('admin.units.destroy', $unit) }}" data-confirm="«{{ $unit->name('uz') }}» birligi o'chirilsinmi?">
                @csrf @method('DELETE')
                <button type="submit" class="action-btn danger" title="O'chirish" aria-label="O'chirish: {{ $unit->name('uz') }}">
                  <svg viewBox="0 0 24 24"><path d="M3 6h18M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6M10 11v6M14 11v6"/></svg>
                </button>
              </form>
              @endunless
            </div>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</div>
@endsection
