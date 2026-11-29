{{-- Replay the first-login tour and menu hints (App\Support\Onboarding), included in every role's profile page --}}
@if(\App\Support\Onboarding::panelFor($user))
<div class="card" style="grid-column:1 / -1">
  <div style="padding:20px 24px;display:flex;justify-content:space-between;align-items:center;gap:20px;flex-wrap:wrap">
    <div style="max-width:520px">
      <div style="font-weight:700;color:var(--ink)">{{ __('tour.restart') }}</div>
      <div class="form-hint">{{ __('tour.restart_hint') }}</div>
    </div>
    <form method="POST" action="{{ route('onboarding.restart') }}">
      @csrf
      <button type="submit" class="btn btn-secondary">{{ __('tour.restart') }}</button>
    </form>
  </div>
</div>
@endif
