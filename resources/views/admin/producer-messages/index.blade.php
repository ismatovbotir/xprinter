@extends('layouts.admin')
@section('title', 'Xprinter vakili xabarlari')
@section('breadcrumb', 'Xprinter vakili xabarlari')

@section('content')
<div class="page-header">
  <div>
    <div class="page-title">Xprinter vakili xabarlari</div>
    <div class="page-subtitle">Yangi mahsulotlar, ehtiyot qismlar va zavod yangiliklari.</div>
  </div>
</div>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Sana</th><th>Turi</th><th>Mavzu</th><th>Kimdan</th><th>Holat</th></tr></thead>
      <tbody>
      @forelse($messages as $message)
        <tr>
          <td class="whitespace-nowrap text-[13px] text-muted">{{ $message->created_at->timezone('Asia/Tashkent')->format('d.m.Y H:i') }}</td>
          <td class="text-[13px]">{{ \App\Models\ProducerMessage::TYPES[$message->type] }}</td>
          <td><a href="{{ route('admin.producer-messages.show', $message) }}" class="break-words text-blue {{ $message->read_at ? 'font-semibold' : 'font-extrabold' }}">{{ $message->subject }}</a>@if($message->file)<span class="block text-xs text-muted">fayl bor</span>@endif</td>
          <td class="text-[13px]">{{ $message->user?->name ?? '—' }}</td>
          <td><span class="badge badge-{{ $message->reply ? 'approved' : ($message->read_at ? 'muted' : 'pending') }}">{{ $message->reply ? 'Javob berilgan' : ($message->read_at ? "O'qilgan" : 'Yangi') }}</span></td>
        </tr>
      @empty
        <tr><td colspan="5" class="py-8! text-center text-muted">Hali xabar yo'q.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
@if($messages->hasPages())<div class="mt-4">{{ $messages->links() }}</div>@endif
@endsection
