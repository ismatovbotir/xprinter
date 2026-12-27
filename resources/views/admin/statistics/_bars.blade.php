{{-- Ranked list with bars. $title, $rows [label => number], $names (optional) [key => label], $note (optional). --}}
@php $max = max(1, ...array_values($rows ?: [1])); @endphp
<section class="card p-5">
  <h2 class="m-0 text-[15px] font-bold text-ink">{{ $title }}</h2>
  @isset($note)<p class="m-0 mt-1 text-xs text-muted">{{ $note }}</p>@endisset
  @forelse($rows as $label => $n)
  <div class="mt-3">
    <div class="flex justify-between gap-3 text-[13px]">
      <span class="min-w-0 truncate text-ink-soft">{{ $names[$label] ?? $label }}</span>
      <span class="font-semibold tabular-nums text-ink">{{ number_format($n, 0, '', ' ') }}</span>
    </div>
    <svg class="mt-1 block h-1.5 w-full" aria-hidden="true"><rect width="{{ round($n / $max * 100, 1) }}%" height="6" rx="3" class="fill-blue"/></svg>
  </div>
  @empty
  <p class="m-0 mt-4 text-[13px] text-muted">Hali ma'lumot yo'q</p>
  @endforelse
</section>
