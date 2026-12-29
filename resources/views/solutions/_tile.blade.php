{{-- $key: solution, $heading: h2/h3, $count: number of models (optional) --}}
<a href="{{ route('solutions.show', $key) }}" class="group flex min-w-0 flex-col rounded-2xl border border-solid border-line bg-surface p-5 no-underline hover:border-blue hover:shadow-card">
    <span class="grid size-11 place-items-center rounded-xl bg-bg-blue text-blue" aria-hidden="true">
        <svg viewBox="0 0 24 24" class="size-6 fill-none stroke-current stroke-2" stroke-linecap="round" stroke-linejoin="round">{!! \App\Support\Solutions::ALL[$key]['icon'] !!}</svg>
    </span>
    <{{ $heading }} class="mb-0 mt-4 text-base font-bold leading-snug text-ink group-hover:text-blue">{{ __("solutions.items.{$key}.name") }}</{{ $heading }}>
    @isset($count)
    <p class="mb-0 mt-2 text-sm text-muted">{{ __("solutions.items.{$key}.sub") }}</p>
    <span class="mt-auto pt-4 text-[13px] font-semibold text-blue">{{ $count ? __('solutions.count', ['count' => $count]) : __('solutions.more') }} →</span>
    @endisset
</a>
