{{-- Columns over time. $title, $points [[label, value]]. Values: hover, keyboard focus or the table. --}}
@php
  $max = max(1, ...array_column($points, 'value'));
  $last = count($points) - 1;
  $marks = [0, intdiv($last, 2), $last];
@endphp
<section class="card p-5">
  <h2 class="m-0 text-[15px] font-bold text-ink">{{ $title }}</h2>
  <div class="mt-8 flex gap-2">
    <div class="flex h-40 w-9 shrink-0 flex-col justify-between text-right text-[11px] tabular-nums leading-none text-muted"><span>{{ number_format($max, 0, '', ' ') }}</span><span>0</span></div>
    <div class="min-w-0 flex-1">
      <div class="flex h-40 border-y border-line">
        @foreach($points as $i => $p)
        <div class="group relative flex h-full min-w-0 flex-1 justify-center outline-none" tabindex="0" aria-label="{{ $p['label'] }}: {{ $p['value'] }}">
          <svg class="h-full w-[70%] max-w-6" aria-hidden="true">
            @if($p['value'])<rect y="{{ round(100 - $p['value'] / $max * 100, 1) }}%" width="100%" height="100%" rx="4" class="fill-blue group-hover:fill-blue-deep group-focus:fill-blue-deep"/>@endif
          </svg>
          <span @class(['pointer-events-none absolute bottom-full z-10 mb-1 hidden whitespace-nowrap rounded-lg bg-ink px-2.5 py-1.5 text-xs text-white group-hover:block group-focus:block', 'left-0' => $i < 3, 'right-0' => $i > $last - 3 && $i >= 3])><b>{{ number_format($p['value'], 0, '', ' ') }}</b> · {{ $p['label'] }}</span>
        </div>
        @endforeach
      </div>
      <div class="mt-1.5 flex justify-between text-[11px] text-muted">@foreach($marks as $m)<span>{{ $points[$m]['label'] }}</span>@endforeach</div>
    </div>
  </div>
  <details class="mt-3 text-[13px] text-ink-soft">
    <summary class="cursor-pointer text-muted">Jadval</summary>
    <div class="mt-2 grid max-h-48 grid-cols-2 gap-x-6 gap-y-1 overflow-y-auto sm:grid-cols-3">
      @foreach($points as $p)<div class="flex justify-between"><span>{{ $p['label'] }}</span><span class="tabular-nums">{{ number_format($p['value'], 0, '', ' ') }}</span></div>@endforeach
    </div>
  </details>
</section>
