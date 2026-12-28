@extends('layouts.admin')
@section('title', "So'rov {$lead->number()}")
@section('breadcrumb', "So'rovlar")

@section('content')
<div class="page-header">
  <div>
    <div class="page-title">So'rov {{ $lead->number() }}</div>
    <div class="page-subtitle">{{ $lead->created_at->timezone('Asia/Tashkent')->format('d.m.Y H:i') }} · Bu modelni hozircha hech kim sotmaydi, xaridorga siz javob berasiz.</div>
  </div>
  <a href="{{ route('admin.leads.index', ['filter' => 'platform']) }}" class="btn btn-ghost">← Ro'yxat</a>
</div>

<div class="card mb-4">
  <dl class="m-0 grid gap-x-5 gap-y-3 p-6 text-sm sm:grid-cols-[160px_1fr]">
    <dt class="text-muted">Mijoz</dt>
    <dd class="m-0 font-bold text-ink">{{ $lead->name }}</dd>
    <dt class="text-muted">Telefon</dt>
    <dd class="m-0"><a href="tel:{{ $lead->phone }}" class="font-mono text-lg font-bold text-blue">{{ $lead->phone }}</a></dd>
    <dt class="text-muted">Model</dt>
    <dd class="m-0 font-mono font-semibold">
      @if($lead->product?->category)
        <a href="{{ route('products.show', [$lead->product->category->slug, $lead->product->slug]) }}" target="_blank" class="text-blue">{{ $lead->product->model_number }}</a>
      @else — @endif
    </dd>
    <dt class="text-muted">Viloyat</dt>
    <dd class="m-0 text-ink">{{ $lead->region?->translations->firstWhere('lang', 'uz')?->name ?? '—' }}</dd>
    <dt class="text-muted">Xaridor tili</dt>
    <dd class="m-0 uppercase text-ink">{{ $lead->lang }}</dd>
    <dt class="text-muted">Xabar</dt>
    <dd class="m-0 whitespace-pre-wrap break-words text-ink">{{ $lead->message ?: '—' }}</dd>
  </dl>
</div>

<form method="POST" action="{{ route('admin.leads.update', $lead) }}" class="card">
  @csrf @method('PATCH')
  <div class="flex flex-col gap-4 p-6">
    <div class="form-group max-w-xs">
      <label class="form-label" for="lead-status">Holat</label>
      <select id="lead-status" name="status" class="form-input">
        @foreach(\App\Models\Lead::STATUSES as $key => $label)
          <option value="{{ $key }}" @selected(old('status', $lead->status) === $key)>{{ $label }}</option>
        @endforeach
      </select>
      @error('status')<div class="form-error">{{ $message }}</div>@enderror
    </div>
    <div class="form-group">
      <label class="form-label" for="lead-reply">Xaridorga javob</label>
      <textarea id="lead-reply" name="reply" rows="4" maxlength="1000" class="form-input" placeholder="Masalan: buyurtma asosida 10 kunda keladi">{{ old('reply', $lead->reply) }}</textarea>
      @error('reply')<div class="form-error">{{ $message }}</div>@enderror
      <div class="form-hint">{{ $lead->telegram_chat_id ? 'Xaridor javobni darhol Telegram orqali oladi.' : "Xaridor javobni so'rov sahifasida ko'radi. Telegram ulanmagan, shuning uchun qo'ng'iroq ham qiling." }}</div>
    </div>
    <div><button type="submit" class="btn btn-primary">Saqlash</button></div>
  </div>
</form>
@endsection
