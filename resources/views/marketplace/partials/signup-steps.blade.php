{{-- Steps of a new owner: sign-up, Telegram (when the site has a bot), company details, approval. $current: telegram | company --}}
@php
  $steps = array_filter([
      'register' => __('cabinet.step_register'),
      'telegram' => app(\App\Services\TelegramBotService::class)->isAvailable() ? 'Telegram' : null,
      'company'  => __('cabinet.company_data'),
      'approve'  => __('cabinet.step_approve'),
  ]);
  $at = array_search($current, array_keys($steps), true);
@endphp
<ol class="m-0 mb-7 flex list-none items-start p-0">
    @foreach(array_values($steps) as $i => $label)
    <li class="relative flex flex-1 flex-col items-center gap-1.5" @if($i === $at) aria-current="step" @endif>
        @if($i > 0)<span class="absolute right-1/2 top-[14px] h-0.5 w-full {{ $i <= $at ? 'bg-blue' : 'bg-line' }}" aria-hidden="true"></span>@endif
        <span class="relative z-10 flex size-[30px] items-center justify-center rounded-full font-mono text-xs font-semibold {{ $i < $at ? 'bg-green text-white' : ($i === $at ? 'bg-blue text-white' : 'bg-line text-muted') }}">{{ $i < $at ? '✓' : $i + 1 }}</span>
        <span class="text-center text-[11px] text-muted">{{ $label }}</span>
    </li>
    @endforeach
</ol>
