@extends('layouts.admin')
@section('title', 'Mahsulotlar')

@section('content')

<div class="page-header">
  <div>
    <div class="page-title">Mahsulotlar <x-help-icon section="admin.products" /></div>
    <div class="page-subtitle">Jami {{ $products->total() }} ta mahsulot. @if($draftCount)<a href="{{ route('admin.products.index', ['status' => 'draft']) }}" class="font-semibold text-blue">Qoralamalar: {{ $draftCount }} ta</a>@endif</div>
  </div>
  <a href="{{ route('admin.products.create') }}" class="btn btn-primary">
    <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
    Mahsulot qo'shish
  </a>
</div>

<form method="GET" action="{{ route('admin.products.index') }}" class="filter-bar">
  <div class="filter-search">
    <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
    <input type="text" name="search" value="{{ request('search') }}" placeholder="Model raqami yoki nomi bo'yicha...">
  </div>
  <select name="category_id" class="filter-select" onchange="this.form.submit()">
    <option value="">Barcha kategoriyalar</option>
    @foreach($categories as $cat)
    <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>
      @if($cat->parent)&nbsp;&nbsp;↳ @endif{{ $cat->translations->firstWhere('lang','uz')?->name ?? $cat->slug }}
    </option>
    @endforeach
  </select>
  <select name="status" class="filter-select" onchange="this.form.submit()" aria-label="Holati">
    <option value="">Barcha holatlar</option>
    <option value="published" @selected(request('status') === 'published')>Chop etilgan</option>
    <option value="draft" @selected(request('status') === 'draft')>Qoralama</option>
  </select>
  @if(request('search') || request('category_id') || request('status'))
    <a href="{{ route('admin.products.index') }}" class="btn btn-ghost">Tozalash</a>
  @endif
</form>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th style="width:56px"></th>
          <th style="width:140px">Model</th>
          <th>Nomi (UZ)</th>
          <th style="width:160px">Kategoriya</th>
          <th class="w-[190px]">Holati</th>
          <th style="width:80px"></th>
        </tr>
      </thead>
      <tbody>
        @forelse($products as $product)
        <tr>
          <td style="padding:8px 8px 8px 16px">
            @if($product->photo)
              <img src="{{ Storage::disk('public')->url($product->photo) }}"
                   style="width:40px;height:40px;object-fit:contain;border-radius:8px;border:1px solid var(--line);background:var(--bg-soft);padding:3px">
            @else
              <div style="width:40px;height:40px;border-radius:8px;border:1px solid var(--line);background:var(--bg-soft);display:flex;align-items:center;justify-content:center">
                <svg viewBox="0 0 24 24" style="width:18px;height:18px;stroke:var(--faint);fill:none;stroke-width:1.5">
                  <rect x="4" y="7" width="16" height="12" rx="1"/><path d="M7 7V4h10v3"/>
                </svg>
              </div>
            @endif
          </td>
          <td>
            <span style="font-family:'JetBrains Mono',monospace;font-size:12px;font-weight:700;color:var(--ink);background:var(--bg-soft);border:1px solid var(--line);padding:3px 10px;border-radius:6px">
              {{ $product->model_number }}
            </span>
          </td>
          <td>
            <div style="font-weight:600;color:var(--ink)">
              {{ $product->translations->firstWhere('lang','uz')?->name ?? '—' }}
            </div>
            <div style="font-size:12px;color:var(--muted)">
              {{ $product->translations->firstWhere('lang','ru')?->name ?? '' }}
            </div>
          </td>
          <td>
            <span style="font-size:12px;background:var(--blue-soft);color:var(--blue-deep);padding:3px 10px;border-radius:6px;font-weight:600">
              {{ $product->category?->translations->firstWhere('lang','uz')?->name ?? '—' }}
            </span>
          </td>
          <td>
            <form method="POST" action="{{ route('admin.products.publish', $product) }}" class="flex flex-wrap items-center gap-2">
              @csrf @method('PATCH')
              <input type="hidden" name="published" value="{{ $product->is_published ? 0 : 1 }}">
              <span class="rounded-md px-2 py-0.5 text-xs font-semibold {{ $product->is_published ? 'bg-blue-soft text-blue-deep' : 'bg-bg-soft text-muted' }}">{{ $product->is_published ? 'Chop etilgan' : 'Qoralama' }}</span>
              <button type="submit" class="cursor-pointer border-0 bg-transparent p-0 text-xs font-semibold text-blue underline"
                      aria-label="{{ $product->model_number }}: {{ $product->is_published ? 'yashirish' : 'chop etish' }}">{{ $product->is_published ? 'Yashirish' : 'Chop etish' }}</button>
            </form>
          </td>
          <td>
            <div class="actions-cell">
              <a href="{{ route('admin.products.leaflet.edit', $product) }}" title="PDF varaqa: {{ $product->leaflets_count ? 'tahrirlangan' : 'avtomatik' }}"
                 class="action-btn w-auto! px-2! text-[11px] font-bold no-underline {{ $product->leaflets_count ? 'text-blue!' : '' }}">PDF</a>
              <a href="{{ route('admin.products.edit', $product) }}" class="action-btn" title="Tahrirlash">
                <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4z"/></svg>
              </a>
              <form method="POST" action="{{ route('admin.products.destroy', $product) }}"
                    data-confirm="{{ $product->model_number }}ni o'chirishni tasdiqlaysizmi?">
                @csrf @method('DELETE')
                <button type="submit" class="action-btn danger" title="O'chirish">
                  <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/></svg>
                </button>
              </form>
            </div>
          </td>
        </tr>
        @empty
        <tr>
          <td colspan="6" style="text-align:center;color:var(--muted);padding:48px 20px">
            @if(request('search') || request('category_id') || request('status'))
              Filtr bo'yicha mahsulot topilmadi
            @else
              Hali mahsulotlar qo'shilmagan
            @endif
          </td>
        </tr>
        @endforelse
      </tbody>
    </table>
  </div>

  @if($products->hasPages())
  <div class="table-footer">
    {{ $products->links() }}
  </div>
  @endif
</div>

@endsection
