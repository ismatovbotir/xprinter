<?php

namespace App\Http\Middleware;

use App\Support\Emulation;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * While an admin emulates another user, nothing is saved: forms are refused, and whatever a page view
 * writes on the way (language, counters, queued messages) is rolled back. New actions are refused by default.
 */
class EmulationReadOnly
{
    /** POST routes that only calculate something. */
    private const READ_ONLY_ROUTES = ['marketplace.rate.preview'];

    /** Livewire actions that only move around the screen. Names starting with "$" are Livewire's own. */
    private const LIVEWIRE_ACTIONS = ['next', 'back', 'choose', 'pick', 'clear', '__dispatch', '__lazyLoad'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! Emulation::active() || $request->routeIs('dev.switch-role')) {
            return $next($request);
        }

        if ($request->routeIs('logout')) {
            return Emulation::stop($request);
        }

        if (! $this->readOnly($request)) {
            return $this->refuse($request);
        }

        $level = DB::transactionLevel();
        DB::beginTransaction();

        try {
            return $next($request);
        } finally {
            DB::rollBack($level);
        }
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
