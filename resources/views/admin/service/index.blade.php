@extends('layouts.admin')
@section('title', "Servis so'rovlari")
@section('breadcrumb', 'Servis')

@section('content')
<div class="page-header">
  <div>
    <div class="page-title">Servis so'rovlari</div>
    <div class="page-subtitle">Ta'mir, sozlash va profilaktika so'rovlari. Qabul qilinmaganlarini servis markazlariga yo'naltiring.</div>
  </div>
</div>

<div class="card" style="margin-bottom:16px">
  <div style="padding:16px 20px;display:flex;gap:32px;flex-wrap:wrap">
    @foreach(['total' => 'Jami', 'week' => '7 kun', 'unclaimed' => 'Qabul qilinmagan', 'serials' => 'Seriya bilan', 'known' => "Xprinter ro'yxatida"] as $key => $label)
      <div><div class="form-hint">{{ $label }}</div><div style="font-family:'JetBrains Mono',monospace;font-size:20px;font-weight:700{{ $key === 'unclaimed' && $stats[$key] ? ';color:var(--orange)' : '' }}">{{ $stats[$key] }}</div></div>
    @endforeach
  </div>
</div>

<div style="margin-bottom:12px;display:flex;gap:8px;flex-wrap:wrap">
  <a href="{{ route('admin.service.index') }}" class="btn {{ !$filter ? 'btn-primary' : 'btn-ghost' }}">Hammasi</a>
  <a href="{{ route('admin.service.index', ['filter' => 'unclaimed']) }}" class="btn {{ $filter === 'unclaimed' ? 'btn-primary' : 'btn-ghost' }}">Qabul qilinmagan</a>
  @foreach(\App\Models\ServiceRequest::STATUSES as $key => $label)
    @continue($key === 'new')
    <a href="{{ route('admin.service.index', ['filter' => $key]) }}" class="btn {{ $filter === $key ? 'btn-primary' : 'btn-ghost' }}">{{ $label }}</a>
  @endforeach
</div>

<div class="card">
  <div class="table-wrap">
    <table>
      <thead><tr><th>Kod</th><th>Mijoz</th><th>Model / S/N</th><th>Xizmat</th><th>Servis markazi</th><th>Holat</th></tr></thead>
      <tbody>
      @forelse($items as $item)
        <tr>
          <td style="font-family:'JetBrains Mono',monospace;font-weight:600">{{ $item->code }}<div class="form-hint">{{ $item->created_at->timezone('Asia/Tashkent')->format('d.m.Y H:i') }}</div></td>
          <td>{{ $item->name }}<div class="form-hint" style="font-family:'JetBrains Mono',monospace">{{ $item->phone }}</div></td>
          <td style="font-family:'JetBrains Mono',monospace">{{ $item->modelLabel() }}
            @if($item->serial)<div class="form-hint">{{ $item->serial }}{{ $item->serial_known ? ' ✓' : '' }}</div>@endif
            @if($item->receipt_path)<div><a href="{{ route('admin.service.receipt', $item) }}" target="_blank" class="form-hint">Chek →</a></div>@endif</td>
          <td style="max-width:300px"><div class="font-semibold">{{ \App\Models\ServiceRequest::KINDS[$item->kind] }}</div>{{ \Illuminate\Support\Str::limit($item->problem, 100) }}</td>
          <td>
            @if($item->company)
              <a href="{{ route('admin.companies.show', $item->company) }}">{{ $item->company->displayName() }}</a>
            @else
              <span style="color:var(--orange)">Kutilmoqda · {{ $item->region?->translations->firstWhere('lang', 'uz')?->name }}</span>
            @endif
          </td>
          <td class="form-hint">{{ \App\Models\ServiceRequest::STATUSES[$item->status] }}</td>
        </tr>
      @empty
        <tr><td colspan="6" style="text-align:center;padding:32px;color:var(--muted)">Hozircha servis so'rovi yo'q.</td></tr>
      @endforelse
      </tbody>
    </table>
  </div>
</div>
@if($items->hasPages())<div style="margin-top:16px">{{ $items->links() }}</div>@endif
@endsection
