<!DOCTYPE html>
<html lang="{{ auth()->user()?->lang ?? 'uz' }}">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>@yield('title', 'Dashboard') — Xprinter Admin</title>

    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
        href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap"
        rel="stylesheet" />

    @vite(['resources/css/admin.css', 'resources/js/app.js'])

    <style>
        :root {
            --bg: #FFFFFF;
            --bg-soft: #F4F8FE;
            --bg-blue: #EAF2FD;
            --surface: #FFFFFF;
            --line: #E3EBF5;
            --line-hi: #C9D6E8;
            --ink: #0A1B3D;
            --ink-soft: #2C3E5C;
            --muted: #5A6A84;
            --faint: #637189;
            --blue: #0066FF;
            --blue-hi: #1A75FF;
            --blue-deep: #0040B8;
            --blue-soft: #DCE9FB;
            --cyan: #00B6E8;
            --green: #00C896;
            --red: #FF3B5C;
            --orange: #FF8C00;
        }

        body {
            font-family: 'Manrope', sans-serif;
            background: var(--bg-soft);
            color: var(--ink);
            display: flex;
            min-height: 100vh;
        }

        /* ── Sidebar ─────────────────────────────── */
        .sidebar {
            width: 260px;
            min-height: 100vh;
            background: var(--surface);
            border-right: 1px solid var(--line);
            display: flex;
            flex-direction: column;
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            z-index: 40;
            transform: translateX(-100%);
            transition: transform 0.28s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .sidebar.open {
            transform: translateX(0);
        }

        /* ── Overlay ─────────────────────────────── */
        .sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(10, 27, 61, 0.4);
            backdrop-filter: blur(2px);
            z-index: 39;
        }

        .sidebar-overlay.open {
            display: block;
        }

        .sidebar-nav {
            flex: 1;
            overflow-y: auto;
            padding: 16px 12px;
        }

        .nav-section-label {
            font-family: 'JetBrains Mono', monospace;
            font-size: 9px;
            font-weight: 500;
            letter-spacing: 0.12em;
            text-transform: uppercase;
            color: var(--faint);
            padding: 0 12px;
            margin: 16px 0 6px;
        }

        .nav-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 12px;
            border-radius: 10px;
            font-size: 13.5px;
            font-weight: 500;
            color: var(--ink-soft);
            text-decoration: none;
            transition: background 0.15s, color 0.15s;
            cursor: pointer;
            margin-bottom: 2px;
        }

        .nav-item:hover {
            background: var(--bg-soft);
            color: var(--ink);
        }

        .nav-item.active {
            background: var(--blue-soft);
            color: var(--blue-deep);
            font-weight: 600;
        }

        .nav-item .nav-icon {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: var(--bg-soft);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: background 0.15s;
        }

        .nav-item.active .nav-icon {
            background: var(--blue-soft);
        }

        .nav-item svg {
            width: 16px;
            height: 16px;
            stroke: var(--muted);
            fill: none;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .nav-item.active svg {
            stroke: var(--blue);
        }

        .nav-badge {
            margin-left: auto;
            background: var(--blue);
            color: #fff;
            font-family: 'JetBrains Mono', monospace;
            font-size: 10px;
            font-weight: 500;
            padding: 2px 7px;
            border-radius: 20px;
        }

        .nav-badge.orange {
            background: var(--orange);
        }

        .sidebar-footer {
            padding: 16px 12px;
            border-top: 1px solid var(--line);
        }

        .user-card {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 12px;
            background: var(--bg-soft);
            cursor: pointer;
        }

        .user-avatar {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--blue), var(--cyan));
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Manrope', sans-serif;
            font-size: 12px;
            font-weight: 800;
            color: #fff;
            flex-shrink: 0;
        }

        .user-name {
            font-size: 13px;
            font-weight: 600;
            color: var(--ink);
        }

        .user-role {
            font-family: 'JetBrains Mono', monospace;
            font-size: 10px;
            color: var(--muted);
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        /* ── Hamburger ───────────────────────────── */
        .hamburger {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--bg-soft);
            border: 1px solid var(--line);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            flex-shrink: 0;
        }

        .hamburger svg {
            width: 18px;
            height: 18px;
            stroke: var(--ink-soft);
            fill: none;
            stroke-width: 2;
            stroke-linecap: round;
        }

        /* ── Main ────────────────────────────────── */
        .main {
            min-width: 0;
            margin-left: 0;
            flex: 1;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            width: 100%;
        }

        /* ── Header ──────────────────────────────── */
        .header {
            background: var(--surface);
            border-bottom: 1px solid var(--line);
            padding: 0 16px;
            height: 60px;
            display: flex;
            align-items: center;
            gap: 10px;
            position: sticky;
            top: 0;
            z-index: 30;
        }

        .header-search {
            display: none;
        }

        .breadcrumb {
            flex: 1;
        }

        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 8px;
            flex: 1;
        }

        .breadcrumb-item {
            font-size: 13px;
            color: var(--muted);
        }

        .breadcrumb-item.current {
            font-weight: 600;
            color: var(--ink);
        }

        .breadcrumb-sep {
            color: var(--faint);
            font-size: 13px;
        }

        .header-search {
            display: flex;
            align-items: center;
            gap: 8px;
            background: var(--bg-soft);
            border: 1px solid var(--line);
            border-radius: 10px;
            padding: 0 14px;
            height: 38px;
            width: 220px;
            transition: border-color 0.15s;
        }

        .header-search:focus-within {
            border-color: var(--blue);
        }

        .header-search svg {
            width: 15px;
            height: 15px;
            stroke: var(--muted);
            fill: none;
            stroke-width: 2;
            flex-shrink: 0;
        }

        .header-search input {
            border: none;
            background: transparent;
            font-family: 'Manrope', sans-serif;
            font-size: 13px;
            color: var(--ink);
            outline: none;
            width: 100%;
        }

        .header-search input::placeholder {
            color: var(--faint);
        }

        .lang-switch {
            display: flex;
            background: var(--bg-soft);
            border: 1px solid var(--line);
            border-radius: 8px;
            overflow: hidden;
        }

        .lang-btn {
            padding: 5px 12px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            font-weight: 500;
            letter-spacing: 0.05em;
            color: var(--muted);
            cursor: pointer;
            border: none;
            background: transparent;
            transition: background 0.15s, color 0.15s;
        }

        .lang-btn.active {
            background: var(--blue);
            color: #fff;
        }

        .header-btn {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--bg-soft);
            border: 1px solid var(--line);
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            position: relative;
            transition: border-color 0.15s;
        }

        .header-btn:hover {
            border-color: var(--line-hi);
        }

        .header-btn svg {
            width: 16px;
            height: 16px;
            stroke: var(--ink-soft);
            fill: none;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .notif-dot {
            position: absolute;
            top: 7px;
            right: 7px;
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--red);
            border: 2px solid var(--surface);
        }

        /* ── Content ─────────────────────────────── */
        .content {
            padding: 16px;
            flex: 1;
        }

        .page-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 12px;
        }

        .page-title {
            font-family: 'Manrope', sans-serif;
            font-size: 22px;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--ink);
        }

        .page-subtitle {
            font-size: 13.5px;
            color: var(--muted);
            margin-top: 4px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 0 20px;
            height: 40px;
            border-radius: 10px;
            font-family: 'Manrope', sans-serif;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            border: none;
            transition: all 0.15s;
        }

        .btn-primary {
            background: var(--blue);
            color: #fff;
            box-shadow: 0 6px 20px rgba(0, 102, 255, 0.28);
        }

        .btn-primary:hover {
            background: var(--blue-hi);
            box-shadow: 0 8px 24px rgba(0, 102, 255, 0.36);
        }

        .btn-ghost,
        .btn-secondary {
            background: var(--surface);
            color: var(--ink-soft);
            border: 1px solid var(--line);
        }

        .btn-ghost:hover,
        .btn-secondary:hover {
            border-color: var(--line-hi);
        }

        .btn svg {
            width: 16px;
            height: 16px;
            stroke: currentColor;
            fill: none;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        /* ── Stat cards ──────────────────────────── */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            margin-bottom: 20px;
        }

        .stat-card {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 20px 22px;
            transition: box-shadow 0.2s, border-color 0.2s;
        }

        .stat-card:hover {
            border-color: var(--line-hi);
            box-shadow: 0 16px 40px rgba(0, 40, 120, 0.07);
        }

        .stat-label {
            font-family: 'JetBrains Mono', monospace;
            font-size: 10px;
            font-weight: 500;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 10px;
        }

        .stat-value {
            font-family: 'Manrope', sans-serif;
            font-size: 26px;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: var(--ink);
            margin-bottom: 6px;
        }

        .stat-delta {
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .stat-delta.up {
            color: var(--green);
        }

        .stat-delta.pending {
            color: var(--orange);
        }

        .stat-icon {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 14px;
        }

        .stat-icon svg {
            width: 20px;
            height: 20px;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
            fill: none;
        }

        .stat-icon.blue {
            background: var(--blue-soft);
        }

        .stat-icon.blue svg {
            stroke: var(--blue);
        }

        .stat-icon.green {
            background: #E0FAF3;
        }

        .stat-icon.green svg {
            stroke: var(--green);
        }

        .stat-icon.cyan {
            background: #E0F6FD;
        }

        .stat-icon.cyan svg {
            stroke: var(--cyan);
        }

        .stat-icon.orange {
            background: #FFF3E0;
        }

        .stat-icon.orange svg {
            stroke: var(--orange);
        }

        /* ── Two column layout ───────────────────── */
        .two-col {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 16px;
        }

        /* ── Table scroll on mobile ──────────────── */
        .card {
            overflow-x: auto;
        }

        /* ── Desktop breakpoint ──────────────────── */
        @media (min-width: 1024px) {
            .sidebar {
                transform: translateX(0);
            }

            .hamburger {
                display: none;
            }

            .main {
                margin-left: 260px;
            }

            .header {
                padding: 0 32px;
                height: 64px;
                gap: 16px;
            }

            .header-search {
                display: flex;
            }

            .content {
                padding: 32px;
            }

            .page-header {
                margin-bottom: 28px;
                flex-wrap: nowrap;
            }

            .stats-grid {
                grid-template-columns: repeat(4, 1fr);
                gap: 16px;
                margin-bottom: 28px;
            }

            .two-col {
                grid-template-columns: minmax(0, 1fr) 340px;
                gap: 20px;
            }

            .card {
                overflow-x: visible;
            }
        }

        /* ── Table card ──────────────────────────── */
        .card {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 16px;
            overflow: hidden;
        }

        .card-header {
            padding: 18px 22px;
            border-bottom: 1px solid var(--line);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .card-title {
            font-family: 'Manrope', sans-serif;
            font-size: 14px;
            font-weight: 700;
            letter-spacing: -0.01em;
            color: var(--ink);
        }

        .card-count {
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            color: var(--muted);
            background: var(--bg-soft);
            border: 1px solid var(--line);
            padding: 3px 10px;
            border-radius: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        thead th {
            font-family: 'JetBrains Mono', monospace;
            font-size: 10px;
            font-weight: 500;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            color: var(--muted);
            padding: 12px 22px;
            text-align: left;
            background: var(--bg-soft);
            border-bottom: 1px solid var(--line);
        }

        tbody tr {
            border-bottom: 1px solid var(--line);
            transition: background 0.12s;
        }

        tbody tr:last-child {
            border-bottom: none;
        }

        tbody tr:hover {
            background: var(--bg-soft);
        }

        tbody td {
            padding: 14px 22px;
            font-size: 13.5px;
            color: var(--ink-soft);
            vertical-align: middle;
        }

        .company-cell {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .company-logo {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: var(--bg-blue);
            border: 1px solid var(--line);
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Manrope', sans-serif;
            font-size: 10px;
            font-weight: 800;
            color: var(--blue-deep);
            flex-shrink: 0;
        }

        .company-name {
            font-weight: 600;
            color: var(--ink);
            font-size: 13.5px;
        }

        .company-inn {
            font-family: 'JetBrains Mono', monospace;
            font-size: 11px;
            color: var(--muted);
        }

        /* ── Status badges ───────────────────────── */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 20px;
            font-family: 'JetBrains Mono', monospace;
            font-size: 10px;
            font-weight: 500;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        .badge::before {
            content: '';
            width: 5px;
            height: 5px;
            border-radius: 50%;
        }

        .badge-approved {
            background: #E0FAF3;
            color: #007A5A;
        }

        .badge-approved::before {
            background: var(--green);
        }

        .badge-pending {
            background: #FFF3E0;
            color: #8B5000;
        }

        .badge-pending::before {
            background: var(--orange);
        }

        .badge-rejected {
            background: #FFEBEE;
            color: #B0001E;
        }

        .badge-rejected::before {
            background: var(--red);
        }

        /* ── Type tags ───────────────────────────── */
        .type-tags {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }

        .type-tag {
            padding: 3px 9px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            background: var(--blue-soft);
            color: var(--blue-deep);
        }

        .type-tag.service {
            background: #E0F6FD;
            color: #005F82;
        }

        .type-tag.partner {
            background: #F0EAFF;
            color: #4B00B8;
        }

        /* ── Action buttons ──────────────────────── */
        .action-btn {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            border: 1px solid var(--line);
            background: var(--surface);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: border-color 0.15s, background 0.15s;
        }

        .action-btn:hover {
            border-color: var(--blue);
            background: var(--blue-soft);
        }

        .action-btn:hover svg {
            stroke: var(--blue);
        }

        .action-btn svg {
            width: 13px;
            height: 13px;
            stroke: var(--muted);
            fill: none;
            stroke-width: 2;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .actions-cell {
            display: flex;
            gap: 5px;
        }

        /* ── Pending list (right col) ─────────────── */
        .pending-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 20px;
            border-bottom: 1px solid var(--line);
            transition: background 0.12s;
        }

        .pending-item:last-child {
            border-bottom: none;
        }

        .pending-item:hover {
            background: var(--bg-soft);
        }

        .pending-logo {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: var(--bg-blue);
            border: 1px solid var(--line);
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Manrope', sans-serif;
            font-size: 11px;
            font-weight: 800;
            color: var(--blue-deep);
            flex-shrink: 0;
        }

        .pending-name {
            font-weight: 600;
            font-size: 13px;
            color: var(--ink);
        }

        .pending-inn {
            font-family: 'JetBrains Mono', monospace;
            font-size: 10px;
            color: var(--muted);
        }

        .pending-actions {
            margin-left: auto;
            display: flex;
            gap: 5px;
        }

        .approve-btn {
            width: 28px;
            height: 28px;
            border-radius: 7px;
            border: none;
            background: #E0FAF3;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.15s;
        }

        .approve-btn:hover {
            background: var(--green);
        }

        .approve-btn:hover svg {
            stroke: #fff;
        }

        .approve-btn svg {
            width: 13px;
            height: 13px;
            stroke: var(--green);
            fill: none;
            stroke-width: 2.5;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        .reject-btn {
            width: 28px;
            height: 28px;
            border-radius: 7px;
            border: none;
            background: #FFEBEE;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.15s;
        }

        .reject-btn:hover {
            background: var(--red);
        }

        .reject-btn:hover svg {
            stroke: #fff;
        }

        .reject-btn svg {
            width: 13px;
            height: 13px;
            stroke: var(--red);
            fill: none;
            stroke-width: 2.5;
            stroke-linecap: round;
            stroke-linejoin: round;
        }
    </style>
</head>

<body>

    {{-- Overlay (mobile) --}}
    <div class="sidebar-overlay" id="overlay" onclick="toggleSidebar()"></div>

    {{-- ═══════════════ SIDEBAR ═══════════════ --}}
    <aside class="sidebar">

        {{-- Logo --}}
        <div class="sidebar-logo">
            <div class="sidebar-logo-mark">
                <svg viewBox="0 0 24 24">
                    <path d="M5 7h14M5 12h14M5 17h8" />
                </svg>
            </div>
            <div>
                <div class="sidebar-logo-text">XPRINTER</div>
                <div class="sidebar-logo-sub">Admin Panel</div>
            </div>
        </div>

        {{-- Navigation --}}
        <nav class="sidebar-nav">

            <span class="nav-section-label">Asosiy</span>

            <a href="{{ route('admin.dashboard') }}" @class([
                'nav-item',
                'active' => request()->routeIs('admin.dashboard'),
            ])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <rect x="3" y="3" width="7" height="7" rx="1" />
                        <rect x="14" y="3" width="7" height="7" rx="1" />
                        <rect x="3" y="14" width="7" height="7" rx="1" />
                        <rect x="14" y="14" width="7" height="7" rx="1" />
                    </svg>
                </div>
                Dashboard
            </a>

            <a href="{{ route('admin.statistics.index') }}" @class(['nav-item', 'active' => request()->routeIs('admin.statistics.*')])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24"><path d="M3 3v18h18"/><path d="M8 17v-5M13 17V8M18 17v-8"/></svg>
                </div>
                Statistika
            </a>

            <span class="nav-section-label">Ma'lumotlar</span>

            <a href="{{ route('admin.countries.index') }}" @class([
                'nav-item',
                'active' => request()->routeIs('admin.countries.*'),
            ])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <path d="M2 12h20M12 2a15 15 0 0 0 0 20M12 2a15 15 0 0 1 0 20" />
                    </svg>
                </div>
                Davlatlar
            </a>

            <a href="{{ route('admin.regions.index') }}" @class([
                'nav-item',
                'active' => request()->routeIs('admin.regions.*'),
            ])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M12 2L2 7l10 5 10-5-10-5zM2 17l10 5 10-5M2 12l10 5 10-5" />
                    </svg>
                </div>
                Viloyatlar
            </a>

            <a href="{{ route('admin.cities.index') }}" @class(['nav-item', 'active' => request()->routeIs('admin.cities.*')])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
                        <circle cx="12" cy="10" r="3" />
                    </svg>
                </div>
                Shaharlar
            </a>

            <span class="nav-section-label">Katalog</span>

            <a href="{{ route('admin.categories.index') }}" @class([
                'nav-item',
                'active' => request()->routeIs('admin.categories.*'),
            ])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M4 6h16M4 10h16M4 14h8" />
                    </svg>
                </div>
                Kategoriyalar
            </a>

            <a href="{{ route('admin.parameters.index') }}" @class([
                'nav-item',
                'active' => request()->routeIs('admin.parameters.*'),
            ])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6" />
                    </svg>
                </div>
                Parametrlar
            </a>

            <a href="{{ route('admin.units.index') }}" @class(['nav-item', 'active' => request()->routeIs('admin.units.*')])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24"><path d="M21 8 12 3 3 8v8l9 5 9-5zM3 8l9 5 9-5M12 13v8" /></svg>
                </div>
                O'lchov birliklari
            </a>

            <a href="{{ route('admin.products.index') }}" @class([
                'nav-item',
                'active' => request()->routeIs('admin.products.*'),
            ])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <rect x="2" y="7" width="20" height="14" rx="2" />
                        <path d="M16 7V5a2 2 0 0 0-4 0v2M8 7V5a2 2 0 0 0-4 0v2" />
                    </svg>
                </div>
                Mahsulotlar
            </a>

            <a href="{{ route('admin.checklist') }}" @class(['nav-item', 'active' => request()->routeIs('admin.checklist')])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                </div>
                Kontent nazorati
            </a>

            <a href="{{ route('admin.parts.index') }}" @class(['nav-item', 'active' => request()->routeIs('admin.parts.*')])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94z"/>
                    </svg>
                </div>
                Ehtiyot qismlar
                @php($partRequests = \App\Models\PartRequest::where('status', 'pending')->count())
                @if ($partRequests)
                    <span class="nav-badge orange">{{ $partRequests }}</span>
                @endif
            </a>

            <a href="{{ route('admin.drivers.index') }}" @class(['nav-item', 'active' => request()->routeIs('admin.drivers.*')])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                    </svg>
                </div>
                Fayllar
                @php($fileCount = \App\Models\File::driverTypes()->count())
                @if($fileCount)
                <span class="nav-badge">{{ $fileCount }}</span>
                @endif
            </a>

            <span class="nav-section-label">Kompaniyalar</span>

            <a href="{{ route('admin.companies.index') }}" @class([
                'nav-item',
                'active' => request()->routeIs('admin.companies.index'),
            ])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                        <polyline points="9 22 9 12 15 12 15 22" />
                    </svg>
                </div>
                Barcha kompaniyalar
                @php($total = \App\Models\Company::count())
                @if ($total)
                    <span class="nav-badge">{{ $total }}</span>
                @endif
            </a>

            <a href="{{ route('admin.companies.pending') }}" @class([
                'nav-item',
                'active' => request()->routeIs('admin.companies.pending'),
            ])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <polyline points="12 6 12 12 16 14" />
                    </svg>
                </div>
                Kutilayotganlar
                @php($pending = \App\Models\Company::where('status', 'pending')->count())
                @if ($pending)
                    <span class="nav-badge orange">{{ $pending }}</span>
                @endif
            </a>

            <a href="{{ route('admin.billing.index') }}" @class(['nav-item', 'active' => request()->routeIs('admin.billing.*')])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24"><rect x="1" y="4" width="22" height="16" rx="2" /><line x1="1" y1="10" x2="23" y2="10" /></svg>
                </div>
                Obuna va to'lovlar
                @php($openBills = \App\Models\Invoice::where('status', 'open')->count())
                @if($openBills)<span class="nav-badge orange">{{ $openBills }}</span>@endif
            </a>

            <a href="{{ route('admin.producer-messages.index') }}" @class(['nav-item', 'active' => request()->routeIs('admin.producer-messages.*')])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" /></svg>
                </div>
                Xprinter vakili
                @php($producerNew = \App\Models\ProducerMessage::whereNull('read_at')->count())
                @if($producerNew)<span class="nav-badge orange">{{ $producerNew }}</span>@endif
            </a>

            <a href="{{ route('admin.leads.index') }}" @class(['nav-item', 'active' => request()->routeIs('admin.leads.*')])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24"><path d="M22 12h-6l-2 3h-4l-2-3H2" /><path d="M5.45 5.11L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z" /></svg>
                </div>
                So'rovlar
                @php($unclaimed = \App\Models\Lead::where(fn ($q) => $q->where('type', 'region')->whereNull('company_id'))->orWhere(fn ($q) => $q->where('type', 'platform')->where('status', 'new'))->count())
                @if($unclaimed)<span class="nav-badge orange">{{ $unclaimed }}</span>@endif
            </a>

            <a href="{{ route('admin.service.index') }}" @class(['nav-item', 'active' => request()->routeIs('admin.service.*')])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24"><path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76z" /></svg>
                </div>
                Servis
                @php($unclaimedService = \App\Models\ServiceRequest::whereNull('company_id')->count())
                @if($unclaimedService)<span class="nav-badge orange">{{ $unclaimedService }}</span>@endif
            </a>

            <a href="{{ route('admin.terms.index') }}" @class(['nav-item', 'active' => request()->routeIs('admin.terms.*')])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" /><polyline points="14 2 14 8 20 8" /><polyline points="9 15 11 17 15 13" /></svg>
                </div>
                Hamkorlik shartlari
            </a>

            <a href="{{ route('admin.price-floor.index') }}" @class(['nav-item', 'active' => request()->routeIs('admin.price-floor.*')])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24"><line x1="12" y1="1" x2="12" y2="23" /><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6" /></svg>
                </div>
                Minimal narx
            </a>

            <span class="nav-section-label">Foydalanuvchilar</span>

            <a href="{{ route('admin.users.index') }}" @class(['nav-item', 'active' => request()->routeIs('admin.users.*')])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" />
                        <circle cx="9" cy="7" r="4" />
                        <path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75" />
                    </svg>
                </div>
                Foydalanuvchilar
            </a>

            <span class="nav-section-label">Kontent</span>

            <a href="{{ route('admin.homepage.edit') }}" @class(['nav-item', 'active' => request()->routeIs('admin.homepage.*')])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                        <polyline points="9 22 9 12 15 12 15 22"/>
                    </svg>
                </div>
                Bosh sahifa
            </a>

            <a href="{{ route('admin.banners.index') }}" @class(['nav-item', 'active' => request()->routeIs('admin.banners.*')])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <rect x="3" y="3" width="18" height="14" rx="2"/>
                        <path d="M3 9h18"/>
                    </svg>
                </div>
                Bannerlar
                @php($bannerCount = \App\Models\Banner::where('is_active', true)->count())
                @if($bannerCount)
                <span class="nav-badge">{{ $bannerCount }}</span>
                @endif
            </a>

            <a href="{{ route('admin.messages.index') }}" @class(['nav-item', 'active' => request()->routeIs('admin.messages.*')])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                    </svg>
                </div>
                Xabarlar
                @php($unreadMessagesCount = \App\Models\ClientMessage::where('sender', 'client')->where('is_read', false)->count())
                @if($unreadMessagesCount)
                <span class="nav-badge" data-nav-new>{{ $unreadMessagesCount }}</span>
                @endif
            </a>

            <a href="{{ route('admin.customers.index') }}" @class(['nav-item', 'active' => request()->routeIs('admin.customers.*')])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>
                        <path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
                    </svg>
                </div>
                Mijozlar
            </a>

            <a href="{{ route('admin.chatbot.index') }}" @class(['nav-item', 'active' => request()->routeIs('admin.chatbot.*')])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <rect x="3" y="8" width="18" height="12" rx="2"/>
                        <path d="M12 8V4M8 14h.01M16 14h.01"/>
                    </svg>
                </div>
                Chatbot
                @php($openBotQuestions = \App\Models\ChatbotQuestion::where('status', 'open')->count())
                @if($openBotQuestions)
                <span class="nav-badge" data-nav-new>{{ $openBotQuestions }}</span>
                @endif
            </a>

            <a href="{{ route('admin.help.index') }}" @class(['nav-item', 'active' => request()->routeIs('admin.help.*')])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10"/>
                        <path d="M12 16v-4M12 8h.01"/>
                    </svg>
                </div>
                Yordam
                @php($helpCount = \App\Models\HelpArticle::where('is_active', true)->count())
                @if($helpCount)
                <span class="nav-badge">{{ $helpCount }}</span>
                @endif
            </a>

            <a href="{{ route('admin.kb.index') }}" @class(['nav-item', 'active' => request()->routeIs('admin.kb.*')])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                        <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                    </svg>
                </div>
                Bilimlar bazasi
            </a>

            <span class="nav-section-label">Sozlamalar</span>

            <a href="{{ route('admin.settings.edit') }}" @class([
                'nav-item',
                'active' => request()->routeIs('admin.settings.*'),
            ])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="3" />
                        <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z" />
                    </svg>
                </div>
                Asosiy sozlamalar
            </a>

            <a href="{{ route('admin.ai.edit') }}" @class(['nav-item', 'active' => request()->routeIs('admin.ai.*')])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24"><path d="M12 3l1.9 4.6L18.5 9.5l-4.6 1.9L12 16l-1.9-4.6L5.5 9.5l4.6-1.9z" /><path d="M19 15l.9 2.1 2.1.9-2.1.9L19 21l-.9-2.1-2.1-.9 2.1-.9z" /></svg>
                </div>
                AI yordamchi
                @if(\App\Models\AiSetting::current()->enabled)
                    <span class="nav-badge">ON</span>
                @endif
            </a>

            <a href="{{ route('admin.translations.index') }}" @class([
                'nav-item',
                'active' => request()->routeIs('admin.translations.*'),
            ])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M5 8l6 6" />
                        <path d="M4 14l6-6 2-3" />
                        <path d="M2 5h12" />
                        <path d="M7 2h1" />
                        <path d="M22 22l-5-10-5 10" />
                        <path d="M14 18h6" />
                    </svg>
                </div>
                Tarjimalar
            </a>

            <a href="{{ route('admin.tasks.index') }}" @class(['nav-item', 'active' => request()->routeIs('admin.tasks.*')])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24"><path d="M22 12h-4l-3 9L9 3l-3 9H2" /></svg>
                </div>
                Vazifalar monitori
            </a>

            <a href="{{ route('admin.activity.index') }}" @class([
                'nav-item',
                'active' => request()->routeIs('admin.activity.*'),
            ])>
                <div class="nav-icon">
                    <svg viewBox="0 0 24 24">
                        <path d="M12 8v4l3 3" />
                        <circle cx="12" cy="12" r="9" />
                    </svg>
                </div>
                Audit log
            </a>

        </nav>
        @include('layouts._nav-groups', ['panel' => 'admin', 'open' => false])

        {{-- User footer --}}
        <div class="sidebar-footer">
            <a href="{{ route('admin.profile') }}" class="user-card">
                <div class="user-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</div>
                <div>
                    <div class="user-name">{{ auth()->user()->name }}</div>
                    <div class="user-role">Admin</div>
                </div>
                <svg style="margin-left:auto;width:14px;height:14px;stroke:var(--faint);fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round"
                    viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="1" />
                    <circle cx="12" cy="5" r="1" />
                    <circle cx="12" cy="19" r="1" />
                </svg>
            </a>
        </div>

    </aside>

    {{-- ═══════════════ MAIN ═══════════════════ --}}
    <div class="main">

        {{-- Header --}}
        <header class="header">
            <button class="hamburger" onclick="toggleSidebar()" aria-label="Menu">
                <svg viewBox="0 0 24 24">
                    <line x1="3" y1="6" x2="21" y2="6" />
                    <line x1="3" y1="12" x2="21" y2="12" />
                    <line x1="3" y1="18" x2="21" y2="18" />
                </svg>
            </button>
            <div class="breadcrumb">
                <span class="breadcrumb-item">Admin</span>
                <span class="breadcrumb-sep">/</span>
                <span class="breadcrumb-item current">@yield('title', 'Dashboard')</span>
            </div>

            @include('admin.settings._rate-dialog')

            {{-- Language switcher --}}
            <div class="lang-switch">
                <button class="lang-btn @if (app()->getLocale() === 'uz') active @endif"
                    onclick="window.location='{{ route('lang.switch', 'uz') }}'">UZ</button>
                <button class="lang-btn @if (app()->getLocale() === 'ru') active @endif"
                    onclick="window.location='{{ route('lang.switch', 'ru') }}'">RU</button>
                <button class="lang-btn @if (app()->getLocale() === 'en') active @endif"
                    onclick="window.location='{{ route('lang.switch', 'en') }}'">EN</button>
            </div>

            {{-- Logout --}}
            <form method="POST" action="{{ route('logout') }}" style="display:contents">
                @csrf
                <button type="submit" class="header-btn" title="Chiqish">
                    <svg viewBox="0 0 24 24">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                        <polyline points="16 17 21 12 16 7" />
                        <line x1="21" y1="12" x2="9" y2="12" />
                    </svg>
                </button>
            </form>
        </header>

        {{-- Flash messages --}}
        <div class="flash-container">
            @if (session('success'))
                <div class="flash flash-success">
                    <svg style="width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2.5;stroke-linecap:round;stroke-linejoin:round;flex-shrink:0"
                        viewBox="0 0 24 24">
                        <polyline points="20 6 9 17 4 12" />
                    </svg>
                    {{ session('success') }}
                </div>
            @endif
            @if (session('error'))
                <div class="flash flash-error">
                    <svg style="width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2.5;stroke-linecap:round;stroke-linejoin:round;flex-shrink:0"
                        viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" />
                        <line x1="15" y1="9" x2="9" y2="15" />
                        <line x1="9" y1="9" x2="15" y2="15" />
                    </svg>
                    {{ session('error') }}
                </div>
            @endif
        </div>

        {{-- Page content --}}
        <main class="content">
            @yield('content')
        </main>

    </div>

    @include('layouts._confirm-modal')
    @livewireStyles
    @livewireScripts
    @stack('scripts')
    <script>
        function toggleSidebar() {
            document.querySelector('.sidebar').classList.toggle('open');
            document.getElementById('overlay').classList.toggle('open');
        }
    </script>
<x-onboarding panel="admin" />
<x-dev-role-switcher />
</body>

</html>
