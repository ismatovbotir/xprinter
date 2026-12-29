@extends('layouts.admin')
@section('title', 'Statistika')

@php
  $num = fn ($n) => number_format($n, 0, '', ' ');
  $sourceNames = ['direct' => "To'g'ridan-to'g'ri", 'google' => 'Google', 'yandex' => 'Yandex', 'telegram' => 'Telegram', 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'youtube' => 'YouTube', 'ai' => 'AI yordamchilar', 'other' => 'Boshqa saytlar'];
  $sectionNames = ['home' => 'Bosh sahifa', 'product' => 'Mahsulot', 'catalog' => 'Katalog', 'compare' => 'Taqqoslash', 'solutions' => 'Yechimlar', 'partner' => 'Diler sahifasi', 'partners' => "Dilerlar ro'yxati", 'drivers' => 'Drayverlar', 'support' => 'Yordam', 'service' => "Ta'mir so'rovi", 'about' => 'Biz haqimizda', 'contact' => 'Aloqa'];
@endphp

@section('content')
<div class="page-header">
  <div>
    <h1 class="page-title">Statistika</h1>
    <div class="page-subtitle">{{ $since ? 'Tashrif va qidiruvlar '.\Illuminate\Support\Carbon::parse($since)->format('d.m.Y').' dan beri yig\'iladi' : 'Tashrif va qidiruvlar bugundan yig\'ila boshlaydi' }}</div>
  </div>
  <a href="{{ route('admin.statistics.export', ['days' => $days]) }}" class="btn btn-ghost">CSV yuklab olish</a>
</div>

<nav class="mb-5 flex flex-wrap gap-2" aria-label="Davr">
  @foreach(\App\Services\StatisticsReport::PERIODS as $value => $label)
  <a href="{{ route('admin.statistics.index', ['days' => $value]) }}" @if($value === $days) aria-current="page" @endif
     @class(['rounded-full border px-4 py-2 text-[13px] font-semibold no-underline', 'border-blue bg-blue text-white' => $value === $days, 'border-line bg-surface text-ink-soft hover:border-blue' => $value !== $days])>{{ $label }}</a>
  @endforeach
</nav>

<div class="mb-5 grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
  @foreach($tiles as [$label, $value, $previous, $unit])
  <div class="card p-4">
    <div class="text-[13px] text-muted">{{ $label }}</div>
    <div class="mt-1 text-2xl font-bold text-ink">{{ $num($value) }}@if($unit) <span class="text-sm font-medium text-muted">{{ $unit }}</span>@endif</div>
    <div class="mt-1 text-xs text-muted">@if($previous === null)Taqqoslash uchun ma'lumot yo'q @elseif($previous === 0)Oldingi davrda 0 @else{{ $value >= $previous ? '▲ +' : '▼ −' }}{{ abs(round(($value - $previous) / $previous * 100)) }}% oldingi davrga nisbatan @endif</div>
  </div>
  @endforeach
</div>

<div class="mb-5 grid gap-4 lg:grid-cols-2">
  @include('admin.statistics._funnel', ['title' => 'Xaridor yo\'li', 'note' => 'Foiz oldingi bosqichga nisbatan. Telegram va chatdan kelgan so\'rovlar ham kiradi.', 'steps' => $buyerFunnel])
  @include('admin.statistics._funnel', ['title' => 'Diler yo\'li', 'note' => 'Butun davr uchun. Foiz oldingi bosqichga nisbatan.', 'steps' => $dealerFunnel])
  @include('admin.statistics._columns', ['title' => 'Tashriflar', 'points' => $visitTrend])
  @include('admin.statistics._columns', ['title' => "So'rovlar", 'points' => $leadTrend])
</div>

<div class="mb-5 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
  @include('admin.statistics._bars', ['title' => 'Qayerdan kelishdi', 'rows' => $sources, 'names' => $sourceNames])
  @include('admin.statistics._bars', ['title' => 'Sayt bo\'limlari', 'rows' => $sections, 'names' => $sectionNames])
  @include('admin.statistics._bars', ['title' => 'Qurilma', 'rows' => $devices, 'names' => ['mobile' => 'Telefon', 'desktop' => 'Kompyuter', 'tablet' => 'Planshet']])
  @include('admin.statistics._bars', ['title' => 'Til', 'rows' => $languages, 'names' => ['uz' => "O'zbekcha", 'ru' => 'Ruscha', 'en' => 'Inglizcha']])
</div>

<section class="card mb-5">
  <div class="card-header"><div class="card-title">Viloyatlar: talab va dilerlar</div></div>
  <div class="table-wrap">
    <table>
      <thead><tr><th>Viloyat</th><th>So'rovlar</th><th>Hech kim olmagan</th><th>Servis so'rovlari</th><th>Faol dilerlar</th><th></th></tr></thead>
      <tbody>
        @foreach($regions as $r)
        <tr>
          <td class="font-medium text-ink">{{ $r->name }}</td>
          <td class="tabular-nums">{{ $r->leads }}</td><td class="tabular-nums">{{ $r->waiting }}</td>
          <td class="tabular-nums">{{ $r->repairs }}</td><td class="tabular-nums">{{ $r->dealers }}</td>
          <td>@if($r->dealers === 0 && $r->leads + $r->repairs > 0)<span class="badge badge-pending">Talab bor, diler yo'q</span>@endif</td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
</section>

<div class="mb-5 grid gap-5">
  <section class="card min-w-0">
    <div class="card-header"><div class="card-title">Mahsulotlar</div></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Model</th><th>Ko'rishlar</th><th>So'rovlar</th><th>Sotuvchilar</th></tr></thead>
        <tbody>
          @forelse($products as $p)
          <tr>
            <td><a href="{{ route('admin.products.edit', $p->id) }}" class="font-medium text-blue no-underline">{{ $p->name }}</a></td>
            <td class="tabular-nums">{{ $num($p->views) }}</td><td class="tabular-nums">{{ $p->leads }}</td>
            <td>@if($p->sellers)<span class="tabular-nums">{{ $p->sellers }}</span>@else<span class="badge badge-pending">Sotuvchi yo'q</span>@endif</td>
          </tr>
          @empty
          <tr><td colspan="4" class="text-muted">Hali ma'lumot yo'q</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>
  <section class="card min-w-0">
    <div class="card-header"><div class="card-title">Dilerlar</div></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Kompaniya</th><th>Mahsulot</th><th>Ko'rish</th><th>So'rov</th><th>Javobsiz</th><th>Sotildi</th><th>Javob vaqti</th></tr></thead>
        <tbody>
          @forelse($dealers as $d)
          <tr>
            <td><a href="{{ route('admin.companies.show', $d->id) }}" class="font-medium text-blue no-underline">{{ $d->name }}</a></td>
            <td class="tabular-nums">{{ $d->products }}</td><td class="tabular-nums">{{ $num($d->views) }}</td><td class="tabular-nums">{{ $d->leads }}</td>
            <td class="tabular-nums">{{ $d->waiting }}</td><td class="tabular-nums">{{ $d->won }}</td>
            <td class="tabular-nums">{{ $d->hours === null ? '—' : $d->hours.' soat' }}</td>
          </tr>
          @empty
          <tr><td colspan="7" class="text-muted">Hali ma'lumot yo'q</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>
</div>

<div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
  @include('admin.statistics._bars', ['title' => 'Katalogdagi qidiruvlar', 'rows' => $searches])
  @include('admin.statistics._bars', ['title' => 'Topilmagan qidiruvlar', 'rows' => $emptySearches, 'note' => 'Katalogga qo\'shish mumkin bo\'lgan modellar'])
  @include('admin.statistics._bars', ['title' => 'Birga taqqoslangan modellar', 'rows' => $compared])
  @include('admin.statistics._bars', ['title' => 'Yordamdagi qidiruvlar', 'rows' => $helpSearches])
  @include('admin.statistics._bars', ['title' => 'Yordamda topilmadi', 'rows' => $emptyHelp, 'note' => 'Maqola yoki drayver kerak'])
  @include('admin.statistics._bars', ['title' => 'So\'rov manbalari', 'rows' => $leadSources, 'names' => \App\Models\Lead::SOURCES])
  @include('admin.statistics._bars', ['title' => 'Yuklab olingan fayllar', 'rows' => $downloads])
  @include('admin.statistics._bars', ['title' => 'Ta\'mirdagi modellar', 'rows' => $repairs['models'], 'note' => "Kafolat bo'yicha: {$repairs['warranty']}. Kutmoqda: {$repairs['waiting']}. Odatiy muddat: ".($repairs['days'] === null ? '—' : $repairs['days'].' kun')])
  @include('admin.statistics._bars', ['title' => 'Ta\'mir holati', 'rows' => $repairs['statuses'], 'names' => \App\Models\ServiceRequest::STATUSES])
</div>
@endsection
