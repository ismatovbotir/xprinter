@extends('layouts.marketplace')
@section('title', 'Hamkorlik shartlari')
@section('breadcrumb', 'Hamkorlik shartlari')

@section('content')
@php $t = $term->t(); @endphp

<div class="page-header">
  <div>
    <div class="page-title">{{ $t?->title ?? 'Hamkorlik shartlari' }}</div>
    <div class="page-subtitle">Versiya {{ $term->version }} · {{ $term->published_at?->format('d.m.Y') }}</div>
  </div>
</div>

@if($needsAcceptance)
<div class="alert alert-warning" style="margin-bottom:16px">
  @if(auth()->user()->isOwner())
    <strong>Yangi shartlar e'lon qilindi.</strong> Kabinetdan foydalanishni davom ettirish uchun quyidagi matnni o'qib, qabul qiling.
  @else
    <strong>Yangi shartlar e'lon qilindi.</strong> Ularni kompaniya egasi qabul qilishi kerak. Siz ishlashda davom etishingiz mumkin.
  @endif
  @if($term->changes)<div style="margin-top:6px">O'zgarishlar: {{ $term->changes }}</div>@endif
</div>
@endif

<div class="card" style="margin-bottom:16px;max-width:860px">
  <div class="terms-body" style="padding:24px 28px;font-size:14px;line-height:1.7;color:var(--ink-soft)">
    {!! $t?->body !!}
  </div>
</div>

@if($needsAcceptance && auth()->user()->isOwner())
<form method="POST" action="{{ route('marketplace.terms.accept') }}" class="card" style="max-width:860px;margin-bottom:16px">
  @csrf
  <input type="hidden" name="version" value="{{ $term->version }}">
  <div style="padding:18px 22px;display:flex;flex-direction:column;gap:14px">
    <label style="display:flex;gap:10px;align-items:flex-start;cursor:pointer;font-size:13.5px">
      <input type="checkbox" name="agree" value="1" style="width:16px;height:16px;accent-color:var(--blue);margin-top:2px">
      <span>«{{ auth()->user()->company->displayName() }}» nomidan hamkorlik shartlarining {{ $term->version }}-versiyasini o'qidim va qabul qilaman.</span>
    </label>
    @error('agree')<div class="invalid-feedback" style="display:block">{{ $message }}</div>@enderror
    @error('version')<div class="invalid-feedback" style="display:block">{{ $message }}</div>@enderror
    <div><button type="submit" class="btn btn-primary">Qabul qilaman</button></div>
  </div>
</form>
@endif

@if($accepted->isNotEmpty())
<div class="card" style="max-width:860px">
  <div class="card-header"><div class="card-title">Qabul qilingan versiyalar</div></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Versiya</th><th>Sana</th><th>Kim</th></tr></thead>
      <tbody>
      @foreach($accepted as $a)
        <tr>
          <td style="font-family:'JetBrains Mono',monospace">v{{ $a->term->version }}</td>
          <td>{{ $a->accepted_at->format('d.m.Y H:i') }}</td>
          <td>{{ $a->user?->name ?? '—' }}</td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
</div>
@endif

<p style="margin-top:16px;font-size:12px;color:var(--muted)">Ommaviy versiya: <a href="{{ route('partners.terms') }}" target="_blank" rel="noopener">{{ route('partners.terms') }}</a></p>
@endsection
