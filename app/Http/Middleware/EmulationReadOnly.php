<?php

namespace App\Http\Middleware;

use App\Http\Controllers\DevRoleSwitchController;
use App\Support\Emulation;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves the page with sample data while an admin emulates another role (App\Support\Emulation). Forms are refused,
 * and whatever a page view writes on the way is rolled back. New actions are refused by default.
 * Runs before route model binding, so links to sample records are found.
 */
class EmulationReadOnly
{
    /** POST routes that only calculate something. */
    private const READ_ONLY_ROUTES = ['marketplace.rate.preview'];

    /** Livewire actions that only move around the screen. Names starting with "$" are Livewire's own. */
    private const LIVEWIRE_ACTIONS = ['next', 'back', 'choose', 'pick', 'clear', '__dispatch', '__lazyLoad'];

    public function handle(Request $request, Closure $next): Response
    {
        // A session from before 2026-12-29, when the switcher signed the admin in as a real user: end it.
        if ($request->hasSession() && $request->session()->has(DevRoleSwitchController::IMPERSONATOR_KEY) && ! app()->environment('local')) {
            Auth::logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/');
        }

        $role = Emulation::requested($request);

        if (! $role || $request->routeIs('dev.switch-role')) {
            return $next($request);
        }

        if ($request->routeIs('logout')) {
            Emulation::stop($request);

            return redirect('/admin');
        }

        return $this->readOnly($request) ? Emulation::run($request, $role, $next) : $this->refuse($request);
    }

    private function readOnly(Request $request): bool
    {
        if ($request->isMethodSafe() || $request->routeIs(...self::READ_ONLY_ROUTES)) {
            return true;
        }

        if (! $request->routeIs('*livewire.update')) {
            return false;
        }

        foreach ((array) $request->input('components') as $component) {
            foreach ((array) data_get($component, 'calls') as $call) {
                $method = data_get($call, 'method');
                if (! is_string($method) || (! str_starts_with($method, '$') && ! in_array($method, self::LIVEWIRE_ACTIONS, true))) {
                    return false;
                }
            }
        }

        return true;
    }

    private function refuse(Request $request): Response
    {
        if ($request->expectsJson() || $request->ajax() || $request->hasHeader('X-Livewire')) {
            return response()->json(['message' => __('emulation.blocked')], 403, ['X-Emulation' => 'read-only']);
        }

        return back()->with('emulation_blocked', true);
    }
}
