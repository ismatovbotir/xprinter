@extends('layouts.admin')
@section('title', $message->subject)
@section('breadcrumb', 'Xprinter vakili xabarlari')

@section('content')
<div class="page-header">
  <div class="min-w-0">
    <div class="page-title break-words">{{ $message->subject }}</div>
    <div class="page-subtitle">{{ \App\Models\ProducerMessage::TYPES[$message->type] }} · {{ $message->user?->name ?? '—' }} · {{ $message->created_at->timezone('Asia/Tashkent')->format('d.m.Y H:i') }}</div>
  </div>
  <a href="{{ route('admin.producer-messages.index') }}" class="btn btn-ghost">← Ro'yxat</a>
</div>

<div class="card mb-4 p-6">
  <div class="whitespace-pre-wrap break-words text-sm text-ink">{{ $message->body }}</div>
  @if($message->file)
  <a href="{{ route('admin.producer-messages.file', $message) }}" class="mt-4 inline-block break-all text-sm font-semibold text-blue">Faylni yuklab olish: {{ $message->file_name }}</a>
  @endif
  @if($message->type === 'part' || $message->type === 'product')
  <div class="mt-5"><a href="{{ route('admin.products.create') }}" class="btn btn-secondary">Katalogga qo'shish</a></div>
  @endif
</div>

<form method="POST" action="{{ route('admin.producer-messages.reply', $message) }}" class="card flex flex-col gap-4 p-6">
  @csrf @method('PATCH')
  <div class="form-group">
    <label class="form-label" for="pm-reply">Javob</label>
    <textarea id="pm-reply" name="reply" rows="5" required maxlength="3000" class="form-input">{{ old('reply', $message->reply) }}</textarea>
    @error('reply')<div class="form-error">{{ $errors->first('reply') }}</div>@enderror
    <div class="form-hint">Vakil javobni o'z kabinetida ko'radi. Xabarnomalar yoqilgan bo'lsa, Telegram yoki email orqali ham oladi.</div>
  </div>
  <div><button type="submit" class="btn btn-primary">Javob berish</button></div>
</form>
@endsection
