@extends('layouts.admin')
@section('title', $term ? "Shartlar v{$term->version}" : 'Yangi versiya')
@section('breadcrumb', 'Hamkorlik shartlari')

@section('content')
<div class="page-header">
  <div>
    <h1 class="page-title">{{ $term ? "Shartlar v{$term->version} (qoralama)" : 'Yangi versiya' }}</h1>
    <div class="page-subtitle">{{ $term ? "E'lon qilinguncha o'zgartirish mumkin" : "Oxirgi versiya matni nusxalandi — kerakli joylarni o'zgartiring" }}</div>
  </div>
  <a href="{{ route('admin.terms.index') }}" class="btn btn-ghost">← Ro'yxat</a>
</div>

@if($term?->isPublished())
<div class="alert alert-warning">Bu versiya e'lon qilingan va o'zgartirilmaydi.</div>
@endif

<form method="POST" action="{{ $term ? route('admin.terms.update', $term) : route('admin.terms.store') }}">
  @csrf
  @if($term) @method('PUT') @endif

  <div class="card" style="margin-bottom:16px">
    <div style="padding:20px;display:grid;grid-template-columns:160px 1fr;gap:16px">
      <div class="form-group">
        <label class="form-label" for="f-version">Versiya <span style="color:var(--red)">*</span></label>
        <input id="f-version" type="text" name="version" class="form-input {{ $errors->has('version') ? 'is-invalid' : '' }}" value="{{ old('version', $suggestedVersion) }}" style="font-family:'JetBrains Mono',monospace" required>
        @error('version')<div class="invalid-feedback" style="display:block">{{ $message }}</div>@enderror
      </div>
      <div class="form-group">
        <label class="form-label" for="f-changes">Nima o'zgardi (dilerlarga ko'rsatiladi)</label>
        <input id="f-changes" type="text" name="changes" class="form-input" maxlength="1000" value="{{ old('changes', $term?->changes) }}" placeholder="Masalan: 4-band — so'rovlarga javob muddati 24 soat">
      </div>
    </div>
  </div>

  <div class="card" style="margin-bottom:20px">
    <div class="card-header"><div class="card-title">Matn (3 tilda)</div></div>
    <div style="padding:20px;display:flex;flex-direction:column;gap:24px">
      @foreach(['uz' => "O'zbek", 'ru' => 'Ruscha', 'en' => 'Ingliz'] as $lang => $langName)
        @php $tr = $source?->translations->firstWhere('lang', $lang); @endphp
        <div>
          <div style="font-weight:600;color:var(--blue);margin-bottom:12px;font-size:12px;text-transform:uppercase">{{ $langName }}</div>
          <div class="form-group" style="margin-bottom:12px">
            <label class="form-label" for="f-title_{{ $lang }}">Sarlavha <span style="color:var(--red)">*</span></label>
            <input id="f-title_{{ $lang }}" type="text" name="title_{{ $lang }}" class="form-input {{ $errors->has("title_$lang") ? 'is-invalid' : '' }}" value="{{ old("title_$lang", $tr?->title) }}" required>
            @error("title_$lang")<div class="invalid-feedback" style="display:block">{{ $message }}</div>@enderror
          </div>
          <div class="form-group">
            <label class="form-label" for="f-body_{{ $lang }}">Matn (HTML) <span style="color:var(--red)">*</span></label>
            <textarea id="f-body_{{ $lang }}" name="body_{{ $lang }}" rows="16" class="form-input {{ $errors->has("body_$lang") ? 'is-invalid' : '' }}" style="font-family:'JetBrains Mono',monospace;font-size:12px" required>{{ old("body_$lang", $tr?->body) }}</textarea>
            @error("body_$lang")<div class="invalid-feedback" style="display:block">{{ $message }}</div>@enderror
            <div class="form-hint">&lt;h2&gt;, &lt;h3&gt;, &lt;p&gt;, &lt;ol&gt;/&lt;ul&gt;/&lt;li&gt;, &lt;strong&gt;, &lt;a href&gt;</div>
          </div>
        </div>
      @endforeach
    </div>
  </div>

  @unless($term?->isPublished())
  <button type="submit" class="btn btn-primary">Qoralamani saqlash</button>
  @endunless
</form>
@endsection
