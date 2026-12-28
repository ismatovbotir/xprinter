@extends('layouts.producer')
@section('title', $partner->anonymousCode())
@section('breadcrumb', __('producer.partners'))

@section('content')
<div class="page-header">
    <div>
        <div class="page-title font-mono">{{ $partner->anonymousCode() }}</div>
        <div class="page-subtitle">{{ __('producer.partners_sub') }}</div>
    </div>
    <a href="{{ route('producer.partners.index') }}" class="btn btn-secondary">{{ __('producer.back') }}</a>
</div>

<form method="POST" action="{{ route('producer.partners.status', $partner) }}" class="card mb-5 flex flex-wrap items-end gap-3 p-6">
    @csrf @method('PATCH')
    <div class="form-group min-w-0 flex-1 basis-60">
        <label class="form-label" for="partner-status">{{ __('producer.badge') }}</label>
        <select id="partner-status" name="manufacturer_status" class="form-input">
            @foreach(['none', 'authorized_partner', 'authorized_distributor'] as $badge)
            <option value="{{ $badge }}" @selected($partner->manufacturer_status === $badge)>{{ __("producer.badge_{$badge}") }}</option>
            @endforeach
        </select>
    </div>
    <button type="submit" class="btn btn-primary">{{ __('producer.save') }}</button>
    <div class="basis-full text-xs text-muted">{{ __('producer.badge_public') }}</div>
</form>

<div class="card mb-5">
    <div class="card-header"><div class="card-title">{{ __('certificates.title') }}</div></div>
    @if($partner->certificates->isEmpty())
    <div class="p-8 text-center text-sm text-muted">{{ __('certificates.none') }}</div>
    @else
    @include('partials._certificates', [
        'certificates' => $partner->certificates,
        'fileUrl' => fn ($c) => route('producer.partners.certificates.file', [$partner, $c]),
        'deleteUrl' => fn ($c) => route('producer.partners.certificates.destroy', [$partner, $c]),
    ])
    @endif
</div>

<form method="POST" action="{{ route('producer.partners.certificates.store', $partner) }}" enctype="multipart/form-data" class="card flex flex-col gap-4 p-6">
    @csrf
    <div class="card-title">{{ __('certificates.add') }}</div>
    <div class="form-group">
        <label class="form-label" for="cert-title">{{ __('certificates.fields.title') }}</label>
        <input id="cert-title" name="title" required maxlength="200" value="{{ old('title') }}" class="form-input @error('title') error @enderror">
        @error('title')<span class="form-error">{{ $message }}</span>@enderror
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="form-group">
            <label class="form-label" for="cert-number">{{ __('certificates.fields.number') }}</label>
            <input id="cert-number" name="number" maxlength="100" value="{{ old('number') }}" class="form-input @error('number') error @enderror">
            @error('number')<span class="form-error">{{ $message }}</span>@enderror
        </div>
        <div class="form-group">
            <label class="form-label" for="cert-until">{{ __('certificates.fields.valid_until') }}</label>
            <input id="cert-until" type="date" name="valid_until" min="{{ now()->toDateString() }}" value="{{ old('valid_until') }}" class="form-input @error('valid_until') error @enderror">
            @error('valid_until')<span class="form-error">{{ $message }}</span>@enderror
        </div>
    </div>
    <div class="form-group">
        <label class="form-label" for="cert-file">{{ __('certificates.fields.file') }}</label>
        <input id="cert-file" type="file" name="file" required accept=".pdf,.jpg,.jpeg,.png,.webp" class="form-input @error('file') error @enderror">
        @error('file')<span class="form-error">{{ $message }}</span>@enderror
        <span class="form-hint">{{ __('certificates.file_hint') }}</span>
    </div>
    <div><button type="submit" class="btn btn-primary">{{ __('certificates.attach') }}</button></div>
</form>
@endsection
