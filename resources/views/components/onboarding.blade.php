{{--
    First-login tour + menu hints for a panel layout (App\Support\Onboarding).
    Usage: <x-onboarding panel="admin" />   ·   :enabled="false" to hold it back (e.g. company not approved yet).
--}}
@props(['panel', 'enabled' => true])
@auth
@php
    // An admin acting as someone else in production must not tick off that user's tour.
    $obAdmin = \App\Http\Controllers\DevRoleSwitchController::realAdmin();
    $obImpersonating = $obAdmin && $obAdmin->id !== auth()->id() && !app()->environment('local');
@endphp
@if($enabled && !$obImpersonating)
<script type="application/json" id="ob-config">@json(\App\Support\Onboarding::config(auth()->user(), $panel))</script>
<style>
    .ob-spot { position: fixed; z-index: 2147482000; border-radius: 12px; pointer-events: none;
        box-shadow: 0 0 0 4px rgba(0,102,255,.55), 0 0 0 9999px rgba(10,27,61,.55); transition: all .2s ease; }
    .ob-shade { position: fixed; inset: 0; z-index: 2147481999; background: transparent; }
    .ob-pop { position: fixed; z-index: 2147482001; width: min(340px, calc(100vw - 32px)); background: #fff; color: #0A1B3D;
        border-radius: 16px; padding: 20px; box-shadow: 0 16px 40px rgba(0,40,120,.25); font-family: 'Manrope', sans-serif; }
    .ob-pop.is-center { left: 50% !important; top: 50% !important; transform: translate(-50%, -50%); }
    .ob-step { font: 600 11px 'JetBrains Mono', monospace; letter-spacing: .1em; color: #0066FF; text-transform: uppercase; }
    .ob-title { font-family: 'Manrope', sans-serif; font-size: 17px; letter-spacing: -.02em; margin: 8px 0 6px; }
    .ob-text { font-size: 14px; line-height: 1.55; color: #2C3E5C; margin: 0; }
    .ob-actions { display: flex; align-items: center; gap: 8px; margin-top: 16px; }
    .ob-actions .ob-skip { margin-right: auto; background: none; border: 0; color: #6B7B95; cursor: pointer; font: inherit; font-size: 13px; padding: 0; }
    .ob-btn { border: 1px solid #C9D6E8; background: #fff; color: #0A1B3D; border-radius: 9999px; padding: 7px 16px; font: 600 13px 'Manrope', sans-serif; cursor: pointer; }
    .ob-btn.is-primary { background: #0066FF; border-color: #0066FF; color: #fff; box-shadow: 0 6px 20px rgba(0,102,255,.3); }
    .ob-dot { display: inline-block; width: 8px; height: 8px; border-radius: 9999px; background: #0066FF; margin-left: auto;
        box-shadow: 0 0 0 0 rgba(0,102,255,.5); animation: ob-pulse 1.8s infinite; flex-shrink: 0; }
    @keyframes ob-pulse { 0% { box-shadow: 0 0 0 0 rgba(0,102,255,.5); } 70% { box-shadow: 0 0 0 7px rgba(0,102,255,0); } 100% { box-shadow: 0 0 0 0 rgba(0,102,255,0); } }
    .ob-tip { position: fixed; z-index: 2147482001; width: 260px; background: #0A1B3D; color: #fff; border-radius: 12px; padding: 12px 14px;
        font: 13px/1.5 'Manrope', sans-serif; box-shadow: 0 16px 40px rgba(0,40,120,.25); pointer-events: none; }
    .ob-tip strong { display: block; margin-bottom: 2px; }
    .ob-tip em { display: inline-block; font: 600 10px 'JetBrains Mono', monospace; letter-spacing: .1em; color: #00B6E8; font-style: normal; text-transform: uppercase; margin-bottom: 4px; }
    @media (prefers-reduced-motion: reduce) { .ob-dot { animation: none; } .ob-spot { transition: none; } }
</style>
<script>
(function () {
    var cfg = JSON.parse(document.getElementById('ob-config').textContent);
    var token = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
    var L = cfg.labels;

    function send(action, key, beacon) {
        var body = new FormData();
        body.append('_token', token); body.append('action', action); body.append('panel', cfg.panel);
        if (key) body.append('key', key);
        if (beacon && navigator.sendBeacon) return navigator.sendBeacon(cfg.endpoint, body);
        fetch(cfg.endpoint, { method: 'POST', body: body, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
    }
    function path(href) { try { return new URL(href, location.href).pathname.replace(/\/+$/, '') || '/'; } catch (e) { return href; } }
    function link(href) {
        var p = path(href);
        return Array.prototype.find.call(document.querySelectorAll('.sidebar a[href]'), function (a) { return path(a.href) === p; }) || null;
    }
    function visible(el) {
        if (!el || !el.offsetParent) return false;
        var r = el.getBoundingClientRect();
        return r.width > 0 && r.right > 0 && r.left < window.innerWidth && r.bottom > 0 && r.top < window.innerHeight;
    }
    function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

    // One visit per browser session counts towards the hint limit.
    if (!sessionStorage.getItem('ob-visit-' + cfg.panel)) { sessionStorage.setItem('ob-visit-' + cfg.panel, '1'); send('visit'); }

    // ── Tour ──
    function tour() {
        var steps = cfg.steps.filter(function (s) { return !s.href || link(s.href); });   // skip items this user can't see
        if (!steps.length) return;
        var i = 0, shade = document.createElement('div'), spot = document.createElement('div'), pop = document.createElement('div');
        shade.className = 'ob-shade'; spot.className = 'ob-spot'; pop.className = 'ob-pop';
        pop.setAttribute('role', 'dialog'); pop.setAttribute('aria-modal', 'true'); pop.setAttribute('aria-labelledby', 'ob-title');
        document.body.append(shade, spot, pop);

        function finish() { shade.remove(); spot.remove(); pop.remove(); document.removeEventListener('keydown', onKey); send('tour_done'); }
        function onKey(e) { if (e.key === 'Escape') finish(); if (e.key === 'ArrowRight') go(1); if (e.key === 'ArrowLeft' && i > 0) go(-1); }
        function go(d) { i += d; if (i >= steps.length) return finish(); render(); }
        function render() {
            var s = steps[i], el = s.href ? link(s.href) : null, last = i === steps.length - 1;
            if (el) el.dispatchEvent(new CustomEvent('nav:reveal', { bubbles: true }));   // open its menu group
            if (el && !visible(el)) el.scrollIntoView({ block: 'center' });
            var show = el && visible(el);
            pop.innerHTML = '<div class="ob-step">' + (i + 1) + ' ' + esc(L.of) + ' ' + steps.length + '</div>'
                + '<h2 class="ob-title" id="ob-title">' + esc(s.title) + '</h2><p class="ob-text">' + esc(s.text) + '</p>'
                + '<div class="ob-actions">' + (last ? '' : '<button type="button" class="ob-skip">' + esc(L.skip) + '</button>')
                + (i > 0 ? '<button type="button" class="ob-btn" data-d="-1">' + esc(L.back) + '</button>' : (last ? '<span style="margin-right:auto"></span>' : ''))
                + '<button type="button" class="ob-btn is-primary" data-d="1">' + esc(last ? L.done : L.next) + '</button></div>';
            pop.querySelectorAll('[data-d]').forEach(function (b) { b.onclick = function () { go(+b.dataset.d); }; });
            var skip = pop.querySelector('.ob-skip'); if (skip) skip.onclick = finish;

            if (show) {
                var r = el.getBoundingClientRect();
                Object.assign(spot.style, { display: 'block', left: (r.left - 4) + 'px', top: (r.top - 4) + 'px', width: (r.width + 8) + 'px', height: (r.height + 8) + 'px' });
                pop.classList.remove('is-center');
                var left = r.right + 16, top = Math.max(16, Math.min(r.top - 12, window.innerHeight - pop.offsetHeight - 16));
                if (left + pop.offsetWidth > window.innerWidth - 16) { left = Math.max(16, r.left); top = Math.min(r.bottom + 12, window.innerHeight - pop.offsetHeight - 16); }
                pop.style.left = left + 'px'; pop.style.top = top + 'px';
            } else {
                // Welcome card, or the menu is collapsed (mobile): centered, whole page dimmed.
                Object.assign(spot.style, { left: '50%', top: '50%', width: '0px', height: '0px' });
                pop.classList.add('is-center');
            }
            pop.querySelector('.ob-btn.is-primary').focus({ preventScroll: true });
        }
        document.addEventListener('keydown', onKey);
        window.addEventListener('resize', function () { if (pop.isConnected) render(); });
        render();
    }

    // ── Menu hints ──
    function hints() {
        var tip = null;
        cfg.hints.forEach(function (h) {
            var a = link(h.href);
            if (!a) return;
            if (path(h.href) === path(location.href)) { send('hint_seen', h.key); return; }   // already here
            var dot = document.createElement('span'); dot.className = 'ob-dot'; dot.setAttribute('aria-hidden', 'true');
            a.appendChild(dot);
            a.setAttribute('aria-description', h.title + ': ' + h.text);
            function show() {
                tip = document.createElement('div'); tip.className = 'ob-tip';
                tip.innerHTML = '<em>' + esc(L.new) + '</em><strong>' + esc(h.title) + '</strong>' + esc(h.text);
                document.body.appendChild(tip);
                var r = a.getBoundingClientRect();
                tip.style.left = Math.min(r.right + 12, window.innerWidth - 276) + 'px';
                tip.style.top = Math.max(12, Math.min(r.top - 6, window.innerHeight - tip.offsetHeight - 12)) + 'px';
            }
            function hide() { if (tip) { tip.remove(); tip = null; } }
            a.addEventListener('mouseenter', show); a.addEventListener('focus', show);
            a.addEventListener('mouseleave', hide); a.addEventListener('blur', hide);
            a.addEventListener('click', function () { hide(); send('hint_seen', h.key, true); });
        });
    }

    function start() { if (cfg.tour) tour(); else hints(); }
    document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', start) : start();
})();
</script>
@endif
@endauth
