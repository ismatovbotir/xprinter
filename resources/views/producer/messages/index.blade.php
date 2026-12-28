@extends('layouts.producer')
@section('title', __('producer_messages.title'))
@section('breadcrumb', __('producer_messages.title'))

@section('content')
<div class="page-header">
    <div>
        <div class="page-title">{{ __('producer_messages.title') }}</div>
        <div class="page-subtitle">{{ __('producer_messages.sub') }}</div>
    </div>
</div>

<form method="POST" action="{{ route('producer.messages.store') }}" enctype="multipart/form-data" class="card mb-5 flex flex-col gap-4 p-6">
    @csrf
    <div class="grid gap-4 sm:grid-cols-[1fr_2fr]">
        <div class="form-group">
            <label class="form-label" for="msg-type">{{ __('producer_messages.fields.type') }}</label>
            <select id="msg-type" name="type" required class="form-input @error('type') error @enderror">
                @foreach(array_keys(\App\Models\ProducerMessage::TYPES) as $type)
                <option value="{{ $type }}" @selected(old('type') === $type)>{{ __("producer_messages.types.{$type}") }}</option>
                @endforeach
            </select>
            @error('type')<span class="form-error">{{ $message }}</span>@enderror
        </div>
        <div class="form-group">
            <label class="form-label" for="msg-subject">{{ __('producer_messages.fields.subject') }}</label>
            <input id="msg-subject" name="subject" required maxlength="200" value="{{ old('subject') }}" class="form-input @error('subject') error @enderror">
            @error('subject')<span class="form-error">{{ $message }}</span>@enderror
        </div>
    </div>
    <div class="form-group">
        <label class="form-label" for="msg-body">{{ __('producer_messages.fields.body') }}</label>
        <textarea id="msg-body" name="body" required rows="6" maxlength="5000" class="form-input @error('body') error @enderror">{{ old('body') }}</textarea>
        @error('body')<span class="form-error">{{ $message }}</span>@enderror
    </div>
    <div class="form-group">
        <label class="form-label" for="msg-file">{{ __('producer_messages.fields.file') }}</label>
        <input id="msg-file" type="file" name="file" accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx,.zip" class="form-input @error('file') error @enderror">
        @error('file')<span class="form-error">{{ $message }}</span>@enderror
        <span class="form-hint">{{ __('producer_messages.file_hint') }}</span>
    </div>
    <div><button type="submit" class="btn btn-primary">{{ __('producer_messages.send') }}</button></div>
</form>

<div class="card">
    <div class="card-header"><div class="card-title">{{ __('producer_messages.mine') }}</div></div>
    @forelse($messages as $item)
    <article class="border-0 border-b border-solid border-line p-6 last:border-b-0">
        <div class="mb-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-[13px] text-muted">
            <span class="badge badge-new">{{ __("producer_messages.types.{$item->type}") }}</span>
            <span>{{ $item->created_at->timezone('Asia/Tashkent')->format('d.m.Y H:i') }}</span>
            <span>{{ __('producer_messages.'.($item->reply ? 'status_answered' : ($item->read_at ? 'status_read' : 'status_sent'))) }}</span>
        </div>
        <h2 class="m-0 break-words text-base font-bold text-ink">{{ $item->subject }}</h2>
        <p class="mb-0 mt-1.5 whitespace-pre-wrap break-words text-sm text-ink-soft">{{ $item->body }}</p>
        @if($item->file)<a href="{{ route('producer.messages.file', $item) }}" class="mt-2 inline-block break-all text-sm font-semibold text-blue">{{ $item->file_name }}</a>@endif
        @if($item->reply)
        <div class="mt-3 rounded-xl bg-bg-blue p-4 text-sm text-ink">
            <div class="mb-1 text-[13px] font-bold">{{ __('producer_messages.reply') }} · {{ $item->replied_at->timezone('Asia/Tashkent')->format('d.m.Y H:i') }}</div>
            <div class="whitespace-pre-wrap break-words">{{ $item->reply }}</div>
        </div>
        @endif
    </article>
    @empty
    <div class="p-8 text-center text-sm text-muted">{{ __('producer_messages.empty') }}</div>
    @endforelse
</div>
@if($messages->hasPages())<div class="mt-4">{{ $messages->links() }}</div>@endif
@endsection
