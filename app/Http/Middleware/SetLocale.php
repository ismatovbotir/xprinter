<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = auth()->user();

        $lang = $user?->role === 'producer'
            ? ($user->lang ?? 'en')
            : ($user?->lang ?? session('lang') ?? 'uz');

        // An emulating admin may read the page in another language; the user's own setting stays.
        if (\App\Support\Emulation::active()) {
            $lang = session('lang') ?? $lang;
        }

        app()->setLocale($lang);

        return $next($request);
    }
}
