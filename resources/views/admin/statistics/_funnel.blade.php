{{-- $title, $note, $steps [label => number]. The percentage compares with the step above. --}}
@php $max = max(1, ...array_values($steps)); $before = null; @endphp
<section class="card p-5">
  <h2 class="m-0 text-[15px] font-bold text-ink">{{ $title }}</h2>
  <p class="m-0 mt-1 text-xs text-muted">{{ $note }}</p>
  <ol class="m-0 mt-4 flex list-none flex-col gap-3.5 p-0">
    @foreach($steps as $label => $n)
    <li>
      <div class="flex items-baseline justify-between gap-3 text-[13px]">
        <span class="text-ink-soft">{{ $label }}</span>
        <span class="tabular-nums"><b class="text-ink">{{ number_format($n, 0, '', ' ') }}</b>@if($before)<span class="ml-2 inline-block w-12 text-right text-muted">{{ round($n / $before * 100) }}%</span>@elseif(! $loop->first)<span class="ml-2 inline-block w-12 text-right text-muted">—</span>@else<span class="ml-2 inline-block w-12"></span>@endif</span>
      </div>
      <svg class="mt-1 block h-3 w-full rounded bg-bg-blue" aria-hidden="true"><rect width="{{ round($n / $max * 100, 1) }}%" height="12" rx="4" class="fill-blue"/></svg>
    </li>
    @php $before = $n; @endphp
    @endforeach
  </ol>
</section>
