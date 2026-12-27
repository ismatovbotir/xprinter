{{-- Subscription status. $variant: 'banner' (layout, only when urgent) or 'card' (dashboard, always). --}}
@php
    $subStatus = $company->subscriptionStatus();
    $subUntil  = $company->activeUntil()?->format('d.m.Y');
    $subDays   = $company->daysLeft();
    $subPrice  = number_format(\App\Models\SiteSetting::current()->subscriptionPrice(), 0, '.', ' ');
    $subUrgent = $subStatus === 'expired' || ($subDays !== null && $subDays <= 7);
    $subText   = match ($subStatus) {
        'not_started' => __('subscription.status_not_started'),
        'trial'       => __('subscription.status_trial', ['days' => $subDays, 'date' => $subUntil]),
        'active'      => __('subscription.status_active', ['date' => $subUntil]),
        'expired'     => __('subscription.status_expired', ['date' => $subUntil]),
    };
    $subTone = $subStatus === 'expired' ? 'danger' : ($subUrgent ? 'warn' : 'info');
@endphp
@if($variant === 'card' || $subUrgent)
<div class="sub-status sub-status-{{ $variant }} is-{{ $subTone }}" role="status">
    <span class="sub-status-dot" aria-hidden="true"></span>
    <div class="sub-status-text">
        <strong>{{ $subText }}</strong>
        @if($subStatus !== 'not_started' && ($subUrgent || $variant === 'card'))
            @php $payContact = $siteSettings->phone ?: ($siteSettings->telegram_url ? preg_replace('~^https?://t\.me/~', '@', $siteSettings->telegram_url) : null); @endphp
            <span>{{ $payContact
                ? __('subscription.how_to_pay', ['price' => $subPrice, 'phone' => $payContact])
                : __('subscription.how_to_pay_short', ['price' => $subPrice]) }}</span>
        @endif
    </div>
</div>
@once
<style>
    .sub-status { display: flex; gap: 10px; align-items: flex-start; font-size: 13px; }
    .sub-status-banner { padding: 10px 24px; border-bottom: 1px solid; }
    .sub-status-card { padding: 14px 18px; border: 1.5px solid; border-radius: 14px; margin-bottom: 20px; }
    .sub-status-text { display: flex; flex-direction: column; gap: 2px; }
    .sub-status-dot { width: 8px; height: 8px; border-radius: 9999px; margin-top: 5px; flex-shrink: 0; }
    .sub-status.is-info   { background: #EAF2FD; border-color: #C9D6E8; color: #0040B8; } .is-info .sub-status-dot { background: #0066FF; }
    .sub-status.is-warn   { background: #FFF8E6; border-color: #FDE3A7; color: #7A4B00; } .is-warn .sub-status-dot { background: #F59E0B; }
    .sub-status.is-danger { background: #FFF1F2; border-color: #FECDD3; color: #9F1239; } .is-danger .sub-status-dot { background: #E11D48; }
</style>
@endonce
@endif
