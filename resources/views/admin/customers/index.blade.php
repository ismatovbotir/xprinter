@extends('layouts.admin')
@section('title', 'Mijozlar')
@section('breadcrumb', 'Mijozlar')

@section('content')
<div class="page-header">
  <div>
    <div class="page-title">Mijozlar</div>
    <div class="page-subtitle">Sayt chati va Telegram bot orqali kontakt qoldirgan xaridorlar</div>
  </div>
  <a href="{{ route('admin.customers.export', request()->query()) }}" class="btn btn-ghost">CSV yuklab olish</a>
</div>

<div class="card mb-4">
  <div class="flex flex-wrap gap-8 px-5 py-4">
    @foreach(['total' => 'Jami', 'week' => '7 kun', 'telegram' => 'Telegram ulangan', 'verified' => 'Telefon tasdiqlangan'] as $key => $label)
      <div>
        <div class="form-hint">{{ $label }}</div>
        <div class="font-mono text-xl font-bold">{{ $stats[$key] }}</div>
      </div>
    @endforeach
  </div>
</div>

<form method="GET" class="mb-3 flex flex-wrap items-center gap-2">
  <input type="search" name="q" value="{{ request('q') }}" placeholder="Ism yoki telefon" class="form-input max-w-[240px]">
  <select name="region" class="form-input max-w-[240px]">
    <option value="">Barcha viloyatlar</option>
    @foreach($regions as $r)
      <option value="{{ $r->id }}" @selected(request('region') == $r->id)>{{ $r->translation?->name }} ({{ $byRegion[$r->id] ?? 0 }})</option>
    @endforeach
  </select>
  <select name="source" class="form-input max-w-[160px]">
    <option value="">Barcha manbalar</option>
    <option value="web" @selected(request('source') === 'web')>Sayt</option>
    <option value="telegram" @selected(request('source') === 'telegram')>Telegram</option>
  </select>
  <button class="btn btn-primary">Filtrlash</button>
</form>

<div class="card">
  @if($customers->isEmpty())
    <div class="p-12 text-center text-muted">Hozircha mijozlar yo'q</div>
  @else
  <div class="table-wrap">
    <table>
      <thead>
        <tr><th>Mijoz</th><th>Telefon</th><th>Viloyat</th><th>Manba</th><th>Xabarlar</th><th>Oxirgi faollik</th></tr>
      </thead>
      <tbody>
        @foreach($customers as $c)
        <tr>
          <td class="font-semibold text-ink">{{ $c->fullName() }}</td>
          <td class="font-mono text-[13px]">
            {{ $c->phone }}
            @if($c->phone_verified)<span class="badge badge-approved ml-1" title="Telegram orqali tasdiqlangan">✓</span>@endif
          </td>
          <td class="text-ink-soft">{{ $c->region?->translation?->name ?? '—' }}</td>
          <td>
            {{ $c->source === 'telegram' ? 'Telegram' : 'Sayt' }}
            @if($c->telegram_chat_id && $c->source !== 'telegram')<span class="text-faint">+ Telegram</span>@endif
          </td>
          <td class="font-mono">{{ $c->messages_count }}</td>
          <td class="text-[13px] text-muted">{{ ($c->last_seen_at ?? $c->created_at)?->format('d.m.Y H:i') }}</td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  @endif
</div>

<div class="mt-4">{{ $customers->links() }}</div>
@endsection
