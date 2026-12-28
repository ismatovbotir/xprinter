@extends('layouts.admin')
@section('title', 'Vazifalar monitori')
@section('breadcrumb', 'Vazifalar monitori')

@php
  $time = fn ($date) => $date ? $date->copy()->timezone('Asia/Tashkent')->format('d.m.Y H:i') : '—';
  $states = ['ok' => ['approved', 'Ishlayapti'], 'running' => ['new', 'Bajarilmoqda'], 'failed' => ['rejected', 'Xato'], 'late' => ['pending', 'Kechikdi'], 'waiting' => ['muted', 'Hali ishlamagan']];
  $stuck = $queue['oldest']?->lt(now()->subMinutes(5));
  [$hookBadge, $hookText] = match ($webhook['state']) {
      'ok' => ['approved', 'Ishlayapti'], 'error' => ['rejected', 'Xato'], 'missing' => ['rejected', 'Webhook ulanmagan'],
      'off' => ['muted', 'Sozlanmagan'], default => ['pending', 'Javob yo\'q'],
  };
@endphp

@section('content')
<div class="page-header">
  <div>
    <div class="page-title">Vazifalar monitori</div>
    <div class="page-subtitle">Saytning fon ishlari: rejadagi vazifalar, xabarlar navbati va Telegram bot. Vaqt — Toshkent bo'yicha.</div>
  </div>
  <a href="{{ route('admin.tasks.index') }}" class="btn btn-ghost">Yangilash</a>
</div>

@php $off = array_filter(['Telegram' => ! \App\Models\SiteSetting::notifies('telegram'), 'Email' => ! \App\Models\SiteSetting::notifies('mail')]); @endphp
@if($off)
<div class="alert alert-warning" role="status">
  <span><strong>{{ implode(' va ', array_keys($off)) }} xabarnomalari o'chirilgan.</strong> <a href="{{ route('admin.settings.edit') }}" class="font-semibold text-blue">Sozlamalarda yoqish</a></span>
</div>
@endif

@unless($cronAlive)
<div class="alert alert-danger" role="alert">
  <span><strong>Cron ishlamayapti.</strong> {{ $cronSeenAt ? "Oxirgi marta: {$time($cronSeenAt)}." : 'Hali bir marta ham ishga tushmagan.' }} Xabarlar, eslatmalar va zaxira nusxalari to'xtab turibdi.</span>
</div>
@endunless

<div class="mb-4 grid gap-4 md:grid-cols-3">
  <div class="card p-5">
    <div class="mb-2 text-[13px] text-muted">Cron</div>
    <span class="badge badge-{{ $cronAlive ? 'approved' : 'rejected' }}">{{ $cronAlive ? 'Ishlayapti' : "To'xtagan" }}</span>
    <div class="mt-2 text-[13px] text-muted">Oxirgi marta: {{ $time($cronSeenAt) }}</div>
  </div>
  <div class="card p-5">
    <div class="mb-2 text-[13px] text-muted">Xabarlar navbati</div>
    <div class="font-mono text-xl font-bold {{ $stuck ? 'text-red' : 'text-ink' }}">{{ $queue['count'] }}</div>
    <div class="mt-1 text-[13px] text-muted">{{ $queue['count'] ? 'Eng eskisi: '.$time($queue['oldest']) : 'Hammasi yuborilgan' }}{{ $failedCount ? " · yuborilmagan: {$failedCount}" : '' }}</div>
  </div>
  <div class="card p-5">
    <div class="mb-2 text-[13px] text-muted">Telegram bot</div>
    <span class="badge badge-{{ $hookBadge }}">{{ $hookText }}</span>
    @if($webhook['error'])<div class="mt-2 break-words text-[13px] text-red">{{ $webhook['error'] }}</div>@endif
    <div class="mt-2 text-[13px] text-muted">Oxirgi yuborilgan xabar: {{ $time($telegram?->ok_at) }}</div>
    @if($telegram?->isFailing())<div class="mt-1 break-words text-[13px] text-red">Oxirgi xabar yuborilmadi ({{ $time($telegram->failed_at) }}): {{ $telegram->error }}</div>@endif
  </div>
</div>

<div class="card mb-4">
  <div class="card-header"><div class="card-title">Rejadagi vazifalar</div></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Vazifa</th><th>Holat</th><th>Oxirgi muvaffaqiyatli</th><th>Keyingi</th></tr></thead>
      <tbody>
      @foreach($tasks as $task)
        <tr>
          <td>
            <div class="font-semibold text-ink">{{ $task['title'] }}</div>
            <div class="font-mono text-xs text-muted">{{ $task['name'] }}</div>
            @if($task['state'] === 'failed')<div class="mt-1 max-w-xl break-words text-xs text-red">{{ $time($task['row']->failed_at) }}: {{ $task['row']->error }}</div>@endif
          </td>
          <td><span class="badge badge-{{ $states[$task['state']][0] }}">{{ $states[$task['state']][1] }}</span></td>
          <td class="text-[13px] text-muted">{{ $time($task['row']?->ok_at) }}@if($task['row']?->seconds !== null) · {{ $task['row']->seconds }} s @endif</td>
          <td class="text-[13px] text-muted">{{ $time($task['next']) }}</td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <div class="card-header"><div class="card-title">Yuborilmagan xabarlar{{ $failedCount ? " ({$failedCount})" : '' }}</div></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Qachon</th><th>Xabar</th><th>Xato</th><th></th></tr></thead>
      <tbody>
      @forelse($failed as $job)
        <tr>
          <td class="whitespace-nowrap text-[13px] text-muted">{{ $time($job['at']) }}</td>
          <td class="font-mono text-xs font-semibold">{{ $job['name'] }}</td>
          <td class="max-w-md break-words text-xs text-red">{{ $job['error'] }}</td>
          <td>
            <div class="flex justify-end gap-2">
              <form method="POST" action="{{ route('admin.tasks.retry', $job['uuid']) }}">@csrf <button type="submit" class="btn btn-secondary whitespace-nowrap">Qayta yuborish</button></form>
              <form method="POST" action="{{ route('admin.tasks.forget', $job['uuid']) }}" data-confirm="Bu xabar yuborilmaydi va ro'yxatdan o'chadi. O'chirilsinmi?">@csrf @method('DELETE') <button type="submit" class="btn btn-ghost">O'chirish</button></form>
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="4" class="py-8! text-center text-muted">Yuborilmagan xabar yo'q.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
@endsection
