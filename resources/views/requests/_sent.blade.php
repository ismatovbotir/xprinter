{{-- After sending a request: follow it on its page or in Telegram. $track, $telegram: links or null. --}}
@if($track)
<div class="mb-3 flex flex-wrap gap-3">
  <a href="{{ $track }}" class="pub-btn pub-btn-primary">{{ __('track.open') }}</a>
  @if($telegram)<a href="{{ $telegram }}" target="_blank" rel="noopener noreferrer" class="pub-btn pub-btn-ghost">{{ __('track.telegram') }}</a>@endif
</div>
@endif
