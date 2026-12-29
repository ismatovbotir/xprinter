@extends('layouts.admin')
@section('title', 'Mahsulotlar')

@section('content')

<div class="page-header">
  <div>
    <div class="page-title">Mahsulotlar <x-help-icon section="admin.products" /></div>
    <div class="page-subtitle">Jami {{ $products->total() }} ta mahsulot. <a href="{{ route('admin.products.index', ['status' => 'draft']) }}" class="font-semibold text-blue">Qoralamalar: <span data-draft-count>{{ $draftCount }}</span> ta</a> <span class="text-red" role="alert" data-publish-error hidden>Saqlanmadi. Sahifani yangilab, qayta urinib ko'ring.</span></div>
  </div>
  <a href="{{ route('admin.products.create') }}" class="btn btn-primary">
    <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
    Mahsulot qo'shish
  </a>
</div>

<form method="GET" action="{{ route('admin.products.index') }}" class="filter-bar">
  <div class="filter-search">
    <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
    <input type="text" name="search" value="{{ (is_string(request('search')) ? request('search') : '') }}" placeholder="Model raqami yoki nomi bo'yicha...">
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
    <option value="missing" @selected(request('status') === 'missing')>Xususiyatlari to'liq emas</option>
  </select>
  @if((is_string(request('search')) ? request('search') : '') || request('category_id') || request('status'))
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
          <th class="w-[120px]">Saytda</th>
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
            @if(request('status') === 'missing')<div class="mt-1 text-xs text-red">Yo'q: {{ $product->missingSpecNames() }}</div>@endif
          </td>
          <td>
            <span style="font-size:12px;background:var(--blue-soft);color:var(--blue-deep);padding:3px 10px;border-radius:6px;font-weight:600">
              {{ $product->category?->translations->firstWhere('lang','uz')?->name ?? '—' }}
            </span>
          </td>
          <td>
            <label class="inline-flex cursor-pointer items-center" title="Saytda ko'rsatish">
              <input type="checkbox" role="switch" class="peer sr-only" data-publish="{{ route('admin.products.publish', $product) }}"
                     aria-label="{{ $product->model_number }}: saytda ko'rsatish" autocomplete="off" @checked($product->is_published)>
              <span class="relative h-6 w-11 rounded-full bg-line-hi transition-colors after:absolute after:left-0.5 after:top-0.5 after:size-5 after:rounded-full after:bg-surface after:transition-transform after:content-[''] peer-checked:bg-blue peer-checked:after:translate-x-5 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-blue peer-disabled:opacity-50" aria-hidden="true"></span>
            </label>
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
            @if((is_string(request('search')) ? request('search') : '') || request('category_id') || request('status'))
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

<script>
  document.querySelectorAll('[data-publish]').forEach((box) => box.addEventListener('change', async () => {
    const error = document.querySelector('[data-publish-error]');
    const wanted = box.checked;
    box.disabled = true;
    error.hidden = true;
    try {
      const r = await fetch(box.dataset.publish, {
        method: 'PATCH',
        headers: {'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': @json(csrf_token())},
        body: JSON.stringify({published: wanted}),
      });
      if (! r.ok) throw new Error(r.status);
      const saved = await r.json();
      box.checked = saved.published;
      document.querySelector('[data-draft-count]').textContent = saved.drafts;
    } catch {
      box.checked = ! wanted;
      error.hidden = false;
    }
    box.disabled = false;
  }));
</script>
@endsection
