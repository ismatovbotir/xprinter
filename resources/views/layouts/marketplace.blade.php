<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>@yield('title', __('cabinet.cabinet')) — Xprinter</title>

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap"
        rel="stylesheet" />

    @vite(['resources/css/admin.css', 'resources/js/app.js'])
</head>

<body>

@php
    $authUser  = auth()->user();
    $company   = $authUser?->company;
    $tgDue     = (bool) $authUser?->mustConnectTelegram();   // the owner's first step, everything else waits for it
    $approved  = ! $tgDue && $company?->status === 'approved';
    $pending   = ! $tgDue && $company?->status === 'pending';
    $rejected  = ! $tgDue && $company?->status === 'rejected';
    $noCompany = ! $tgDue && ! $company;
    $locked    = !$approved;          // everything except onboarding/pending is locked
    $termsDue  = $approved && $company->needsTermsAcceptance();
@endphp

{{-- Sidebar --}}
<div class="sidebar-overlay" id="overlay" onclick="toggleSidebar()"></div>

<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <div class="sidebar-logo-mark">
            <svg viewBox="0 0 24 24" class="is-line"><path d="M6 9V2h12v7"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
        </div>
        <div>
            <div class="sidebar-logo-text">Xprinter</div>
            <div class="sidebar-logo-sub">{{ $company?->brand ?? __('cabinet.cabinet') }}</div>
        </div>
    </div>

    <nav class="sidebar-nav">

        {{-- ── Onboarding step (visible only when not approved) ── --}}
        @if($locked)
        <div class="nav-section-label">{{ __('cabinet.nav_start') }}</div>

        @if($tgDue)
        <a href="{{ route('marketplace.telegram') }}" class="nav-item {{ request()->routeIs('marketplace.telegram') ? 'active' : '' }}">
            <span class="nav-icon">
                <svg viewBox="0 0 24 24"><path d="M22 2 11 13"/><path d="M22 2 15 22l-4-9-9-4z"/></svg>
            </span>
            {{ __('telegram_link.connect') }}
        </a>
        @elseif($noCompany)
        {{-- Step 1: fill in company info --}}
        <a href="{{ route('marketplace.onboarding') }}"
           class="nav-item {{ request()->routeIs('marketplace.onboarding') ? 'active' : '' }}">
            <span class="nav-icon">
                <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            </span>
            {{ __('cabinet.register_company') }}
        </a>
        @else
        {{-- Step 2: waiting for approval --}}
        <a href="{{ route('marketplace.pending') }}"
           class="nav-item {{ request()->routeIs('marketplace.pending') ? 'active' : '' }}"
           style="{{ $rejected ? 'color:var(--red)' : '' }}">
            <span class="nav-icon">
                @if($rejected)
                <svg viewBox="0 0 24 24" style="stroke:var(--red)"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                @else
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                @endif
            </span>
            {{ $rejected ? __('cabinet.app_rejected') : __('cabinet.awaiting') }}
            @if($pending)
            <span style="display:inline-block;width:6px;height:6px;border-radius:50%;background:#F59E0B;margin-left:auto;animation:pulse-dot 1.5s infinite;flex-shrink:0"></span>
            @endif
        </a>
        @endif

        <div style="height:1px;background:var(--line);margin:12px 0"></div>
        <div style="padding:0 12px;font-size:11px;color:var(--faint);display:flex;align-items:center;gap:6px;margin-bottom:6px">
            <svg viewBox="0 0 24 24" style="width:12px;height:12px;stroke:var(--faint);fill:none;stroke-width:2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
            {{ __($tgDue ? 'telegram_link.locked_hint' : 'cabinet.locked_hint') }}
        </div>
        @endif

        {{-- ── Dashboard ── --}}
        <div class="nav-section-label">{{ __('cabinet.main') }}</div>
        @if($approved)
        <a href="{{ route('marketplace.dashboard') }}"
           class="nav-item {{ request()->routeIs('marketplace.dashboard') ? 'active' : '' }}">
            <span class="nav-icon">
                <svg viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
            </span>
            {{ __('cabinet.dashboard') }}
        </a>
        @else
        @include('layouts._nav-locked', ['label' => __('cabinet.dashboard'), 'icon' => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>'])
        @endif

        {{-- ── Leads ── --}}
        @if($approved && $authUser?->hasPermission('view_leads'))
        @php
          $newLeads = \App\Models\Lead::where('company_id', $authUser->company_id)->where('status', 'new')->count()
                    + \App\Models\Lead::openForCompany($authUser->company)->count();
        @endphp
        <a href="{{ route('marketplace.leads.index') }}"
           class="nav-item {{ request()->routeIs('marketplace.leads.*') ? 'active' : '' }}">
            <span class="nav-icon">
                <svg viewBox="0 0 24 24"><path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/></svg>
            </span>
            {{ __('cabinet.leads') }}
            @if($newLeads)<span class="nav-badge" data-nav-new>{{ $newLeads }}</span>@endif
        </a>
        @endif

        {{-- ── Service (service centers) ── --}}
        @if($approved && $authUser?->company?->isServiceCenter() && $authUser->hasPermission('manage_service'))
        @php
          $newService = \App\Models\ServiceRequest::openForCompany($authUser->company)->count()
                      + \App\Models\ServiceRequest::where('company_id', $authUser->company_id)->where('status', 'received')->count();
        @endphp
        <a href="{{ route('marketplace.service.index') }}"
           class="nav-item {{ request()->routeIs('marketplace.service.*') ? 'active' : '' }}">
            <span class="nav-icon">
                <svg viewBox="0 0 24 24"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z"/></svg>
            </span>
            {{ __('cabinet.service') }}
            @if($newService)<span class="nav-badge" data-nav-new>{{ $newService }}</span>@endif
        </a>
        @endif

        {{-- ── Company & Team (owner only) ── --}}
        @if($authUser?->isOwner())
        <div class="nav-section-label">{{ __('cabinet.company') }}</div>
        @if($approved)
        <a href="{{ route('marketplace.company.show') }}"
           class="nav-item {{ request()->routeIs('marketplace.company.*') ? 'active' : '' }}">
            <span class="nav-icon">
                <svg viewBox="0 0 24 24"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
            </span>
            {{ __('cabinet.company_profile') }}
        </a>
        <a href="{{ route('marketplace.locations.index') }}"
           class="nav-item {{ request()->routeIs('marketplace.locations.*') ? 'active' : '' }}">
            <span class="nav-icon">
                <svg viewBox="0 0 24 24"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
            </span>
            {{ __('locations.title') }}
        </a>
        <a href="{{ route('marketplace.team.index') }}"
           class="nav-item {{ request()->routeIs('marketplace.team.*') ? 'active' : '' }}">
            <span class="nav-icon">
                <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            </span>
            {{ __('cabinet.team') }}
        </a>
        <a href="{{ route('marketplace.billing.index') }}"
           class="nav-item {{ request()->routeIs('marketplace.billing.*') ? 'active' : '' }}">
            <span class="nav-icon">
                <svg viewBox="0 0 24 24"><rect x="1" y="4" width="22" height="16" rx="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
            </span>
            {{ __('billing.title') }}
        </a>
        @if(\App\Models\PartnerTerm::current())
        <a href="{{ route('marketplace.terms.show') }}"
           class="nav-item {{ request()->routeIs('marketplace.terms.*') ? 'active' : '' }}">
            <span class="nav-icon">
                <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><polyline points="9 15 11 17 15 13"/></svg>
            </span>
            {{ __('cabinet.terms') }}
        </a>
        @endif
        @else
        @include('layouts._nav-locked', ['label' => __('cabinet.company_profile'), 'icon' => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>'])
        @include('layouts._nav-locked', ['label' => __('cabinet.team'), 'icon' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>'])
        @endif
        @endif

        {{-- ── Assortiment (hidden from an operator without this permission) ── --}}
        @if(! $approved || $authUser?->hasPermission('manage_prices'))
        <div class="nav-section-label">{{ __('cabinet.assortment') }}</div>
        @if($approved && $authUser?->hasPermission('manage_prices'))
        <a href="{{ route('marketplace.assortiment.index') }}"
           class="nav-item {{ request()->routeIs('marketplace.assortiment.*') ? 'active' : '' }}">
            <span class="nav-icon">
                <svg viewBox="0 0 24 24"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><line x1="3" y1="6" x2="3.01" y2="6"/><line x1="3" y1="12" x2="3.01" y2="12"/><line x1="3" y1="18" x2="3.01" y2="18"/></svg>
            </span>
            {{ __('cabinet.products') }}
        </a>
        <a href="{{ route('marketplace.parts.index') }}"
           class="nav-item {{ request()->routeIs('marketplace.parts.*') ? 'active' : '' }}">
            <span class="nav-icon"><svg viewBox="0 0 24 24"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94z"/></svg></span>
            {{ __('part_flow.title') }}
        </a>
        @if($authUser->isOwner())
        <a href="{{ route('marketplace.rate.edit') }}"
           class="nav-item {{ request()->routeIs('marketplace.rate.*') ? 'active' : '' }}">
            <span class="nav-icon">
                <svg viewBox="0 0 24 24"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            </span>
            {{ __('rate.title') }}
        </a>
        @endif
        @else
        @include('layouts._nav-locked', ['label' => __('cabinet.products'), 'icon' => '<line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/>'])
        @endif
        @endif

    </nav>
    @include('layouts._nav-groups', ['panel' => 'marketplace', 'open' => true])

    <div class="sidebar-footer">
        <a href="{{ route('profile.edit') }}" class="user-card" style="text-decoration:none">
            <div class="user-avatar">{{ mb_strtoupper(mb_substr($authUser?->name ?? 'U', 0, 1)) }}</div>
            <div style="flex:1;min-width:0">
                <div class="user-name" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                    {{ $authUser?->name }}
                </div>
                <div class="user-role">{{ $company?->brand ?? $authUser?->role }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}" onclick="event.stopPropagation()">
                @csrf
                <button type="submit" style="background:none;border:none;cursor:pointer;padding:4px" title="{{ __('cabinet.logout') }}">
                    <svg viewBox="0 0 24 24" style="width:16px;height:16px;stroke:var(--muted);fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                </button>
            </form>
        </a>
    </div>
</aside>

{{-- Main --}}
<div class="main">
    <header class="header">
        <button class="hamburger" onclick="toggleSidebar()" aria-label="{{ __('cabinet.menu') }}">
            <svg viewBox="0 0 24 24"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
        </button>

        <div class="breadcrumb">
            <span class="breadcrumb-item">Xprinter</span>
            <span class="breadcrumb-sep">/</span>
            <span class="breadcrumb-item current">@yield('breadcrumb', __('cabinet.cabinet'))</span>
        </div>

        @if($approved)
        @include('marketplace.partials.rate-bar', ['class' => 'ml-auto mr-4 hidden lg:flex'])
        @endif

        <div class="lang-switch">
            <button class="lang-btn @if(app()->getLocale() === 'uz') active @endif"
                    onclick="window.location='{{ route('lang.switch', 'uz') }}'">UZ</button>
            <button class="lang-btn @if(app()->getLocale() === 'ru') active @endif"
                    onclick="window.location='{{ route('lang.switch', 'ru') }}'">RU</button>
            <button class="lang-btn @if(app()->getLocale() === 'en') active @endif"
                    onclick="window.location='{{ route('lang.switch', 'en') }}'">EN</button>
        </div>
    </header>
    @if($approved)
    @include('marketplace.partials.rate-bar', ['class' => 'flex lg:hidden border-b border-line bg-white px-5 py-2'])
    @endif

    {{-- ── Status banner ── --}}
    @if($pending)
    <div style="background:#FFFBEB;border-bottom:1px solid #FDE68A;padding:10px 24px;display:flex;align-items:center;gap:10px;font-size:13px;color:#92400E">
        <span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:#F59E0B;animation:pulse-dot 1.5s infinite;flex-shrink:0"></span>
        <strong>{{ __('cabinet.reviewing_bold') }}</strong>
        {{ __('cabinet.reviewing_text') }}
        <a href="{{ route('marketplace.pending') }}" style="color:#92400E;text-decoration:underline;margin-left:auto;white-space:nowrap">{{ __('cabinet.details') }}</a>
    </div>
    @endif

    @if($rejected)
    <div style="background:#FFF1F2;border-bottom:1px solid #FECDD3;padding:10px 24px;display:flex;align-items:center;gap:10px;font-size:13px;color:#9F1239">
        <svg viewBox="0 0 24 24" style="width:16px;height:16px;stroke:#9F1239;fill:none;stroke-width:2;flex-shrink:0"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
        <strong>{{ __('cabinet.rejected_bold') }}</strong>
        {{ __('cabinet.rejected_fix') }}
        <a href="{{ route('marketplace.onboarding') }}" style="color:#9F1239;text-decoration:underline;margin-left:auto;white-space:nowrap">{{ __('cabinet.details') }}</a>
    </div>
    @endif

    @if($termsDue && ! request()->routeIs('marketplace.terms.*'))
    <div style="background:#FFF8E6;border-bottom:1px solid #FDE3A7;padding:10px 24px;display:flex;align-items:center;gap:10px;font-size:13px;color:#7A4B00">
        <strong>{{ __('cabinet.terms_updated') }}</strong>
        {{ __('cabinet.terms_owner_must') }}
        <a href="{{ route('marketplace.terms.show') }}" style="color:#7A4B00;text-decoration:underline;margin-left:auto;white-space:nowrap">{{ __('cabinet.read') }}</a>
    </div>
    @endif

    @if($approved && $company->trial_started_at)
        @include('marketplace.partials.subscription-status', ['company' => $company, 'variant' => 'banner'])
    @endif

    @if($noCompany)
    <div style="background:#EFF6FF;border-bottom:1px solid #BFDBFE;padding:10px 24px;display:flex;align-items:center;gap:10px;font-size:13px;color:#1E40AF">
        <svg viewBox="0 0 24 24" style="width:16px;height:16px;stroke:#1E40AF;fill:none;stroke-width:2;flex-shrink:0"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
        <strong>{{ __('cabinet.no_company') }}</strong>
        <a href="{{ route('marketplace.onboarding') }}" style="color:#1E40AF;text-decoration:underline;margin-left:auto;white-space:nowrap">{{ __('cabinet.begin') }}</a>
    </div>
    @endif

    <div class="content">
        @if(session('success'))
        <div class="alert alert-success" style="margin-bottom:16px">{{ session('success') }}</div>
        @endif
        @if(session('error'))
        <div class="alert alert-danger" style="margin-bottom:16px">{{ session('error') }}</div>
        @endif

        @yield('content')
    </div>
</div>

<script>
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('overlay').classList.toggle('open');
}
</script>

<style>
@keyframes pulse-dot {
    0%, 100% { opacity: 1; transform: scale(1); }
    50%       { opacity: 0.5; transform: scale(0.8); }
}
.nav-item-locked {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 12px;
    border-radius: 10px;
    font-size: 13.5px;
    font-weight: 500;
    color: var(--faint);
    cursor: not-allowed;
    user-select: none;
    opacity: 0.75;
}
.nav-item-locked .nav-icon {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.nav-item-locked .nav-icon svg {
    width: 16px; height: 16px;
    stroke: var(--faint);
    fill: none;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}
.lock-icon {
    width: 12px; height: 12px;
    stroke: var(--faint);
    fill: none;
    stroke-width: 2;
    flex-shrink: 0;
    margin-left: auto;
}
</style>

@include('layouts._confirm-modal')
<x-onboarding panel="marketplace" :enabled="$approved" />
<x-dev-role-switcher />
</body>
</html>
