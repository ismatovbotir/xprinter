@extends('layouts.admin')
@section('title', 'Hamkorlik shartlari')
@section('breadcrumb', 'Hamkorlik shartlari')

@section('content')
<div class="page-header">
  <div>
    <div class="page-title">Hamkorlik shartlari</div>
    <div class="page-subtitle">Versiyalar. E'lon qilingan versiya o'zgarmaydi — o'zgartirish uchun yangi versiya yarating. E'londan keyin har bir kompaniya egasi yangi shartlarni qabul qilmaguncha kabinetga kira olmaydi.</div>
  </div>
  <a href="{{ route('admin.terms.create') }}" class="btn btn-primary">+ Yangi versiya</a>
</div>

@if($current)
<div class="card" style="margin-bottom:16px">
  <div style="padding:16px 20px;display:flex;gap:32px;flex-wrap:wrap;align-items:center">
    <div><div class="form-hint">Amaldagi versiya</div><div style="font-family:'JetBrains Mono',monospace;font-size:20px;font-weight:700">v{{ $current->version }}</div></div>
    <div><div class="form-hint">Qabul qilgan</div><div style="font-family:'JetBrains Mono',monospace;font-size:20px;font-weight:700">{{ $approved - $pendingCompanies->count() }} / {{ $approved }}</div></div>
    <a href="{{ route('partners.terms') }}" target="_blank" rel="noopener" style="margin-left:auto">Ommaviy sahifa →</a>
  </div>
  @if($pendingCompanies->isNotEmpty())
  <div style="padding:0 20px 16px;font-size:13px;color:var(--muted)">
    Hali qabul qilmagan:
    @foreach($pendingCompanies->take(30) as $c)<a href="{{ route('admin.companies.show', $c) }}">{{ $c->displayName() }}</a>@if(! $loop->last), @endif @endforeach
    @if($pendingCompanies->count() > 30) va yana {{ $pendingCompanies->count() - 30 }} ta @endif
  </div>
  @endif
</div>
@else
<div class="alert alert-warning" style="margin-bottom:16px">Hali birorta versiya e'lon qilinmagan: dilerlar shartlarni qabul qilmasdan ishlaydi.</div>
@endif

<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Versiya</th><th>Holat</th><th>E'lon qilingan</th><th>O'zgarishlar</th><th style="text-align:right">Qabul qilgan</th><th></th></tr></thead>
      <tbody>
      @forelse($terms as $term)
        <tr>
          <td style="font-family:'JetBrains Mono',monospace;font-weight:600">v{{ $term->version }}</td>
          <td>
            @if($current?->id === $term->id)<span class="badge badge-approved">Amalda</span>
            @elseif($term->isPublished())<span class="badge badge-muted">Arxiv</span>
            @else<span class="badge badge-pending">Qoralama</span>@endif
          </td>
          <td class="form-hint">{{ $term->published_at?->format('d.m.Y H:i') ?? '—' }}</td>
          <td class="form-hint">{{ Str::limit($term->changes, 80) ?: '—' }}</td>
          <td style="text-align:right;font-family:'JetBrains Mono',monospace">{{ $term->agreements_count }}</td>
          <td style="text-align:right;white-space:nowrap">
            @if($term->isPublished())
              <a href="{{ route('partners.terms', ['v' => $term->version]) }}" target="_blank" rel="noopener" class="btn btn-ghost btn-sm">Ko'rish</a>
            @else
              <a href="{{ route('admin.terms.edit', $term) }}" class="btn btn-ghost btn-sm">Tahrirlash</a>
              <form method="POST" action="{{ route('admin.terms.publish', $term) }}" style="display:inline" onsubmit="return confirm('v{{ $term->version }} e\'lon qilinsinmi? Barcha kompaniya egalari uni qabul qilishi kerak bo\'ladi.')">
                @csrf
                <button class="btn btn-primary btn-sm">E'lon qilish</button>
              </form>
              <form method="POST" action="{{ route('admin.terms.destroy', $term) }}" style="display:inline" onsubmit="return confirm('Qoralama o\'chirilsinmi?')">
                @csrf @method('DELETE')
                <button class="btn btn-ghost btn-sm" style="color:var(--red)">O'chirish</button>
              </form>
            @endif
          </td>
        </tr>
      @empty
        <tr><td colspan="6" style="text-align:center;padding:32px;color:var(--muted)">Versiyalar yo'q. «Yangi versiya» tugmasini bosing.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
