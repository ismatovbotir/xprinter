@extends('layouts.producer')
@section('title', __('producer.import'))
@section('breadcrumb', __('producer.import'))

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">{{ __('producer.import') }}</div>
        <div class="page-subtitle">{{ __('producer.import_sub') }}</div>
    </div>
    <a href="{{ route('producer.serials.index') }}" class="btn btn-secondary">{{ __('producer.back') }}</a>
</div>

<form method="POST" action="{{ route('producer.serials.store') }}" enctype="multipart/form-data" class="card flex flex-col gap-5 p-6">
    @csrf
    <div class="form-group">
        <label class="form-label" for="product_id">{{ __('producer.model') }}</label>
        <select id="product_id" name="product_id" required class="form-input @error('product_id') error @enderror">
            <option value="">{{ __('producer.choose_model') }}</option>
            @foreach($products as $product)
            <option value="{{ $product->id }}" @selected(old('product_id') == $product->id)>{{ $product->model_number }}</option>
            @endforeach
        </select>
        @error('product_id')<span class="form-error">{{ $message }}</span>@enderror
    </div>

    <div class="form-group">
        <label class="form-label" for="csv">{{ __('producer.file') }}</label>
        <input id="csv" type="file" name="csv" accept=".csv,.txt" required class="form-input @error('csv') error @enderror">
        @foreach($errors->get('csv') as $message)<span class="form-error">{{ $message }}</span>@endforeach
        <span class="form-hint">{{ __('producer.file_hint') }}</span>
    </div>

    <div class="rounded-xl bg-bg-soft p-4 text-sm text-muted">
        <div class="mb-1 font-semibold text-ink-soft">{{ __('producer.example') }}</div>
        <code class="block font-mono text-xs leading-relaxed text-ink">SN123456789<br>SN987654321</code>
        <div class="mt-2">{{ __('producer.excel_hint') }}</div>
    </div>

    <div><button type="submit" class="btn btn-primary">{{ __('producer.upload') }}</button></div>
</form>
@endsection
