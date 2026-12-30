<?php

namespace App\Http\Middleware;

use App\Support\Seo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        self::apply();

        return $next($request);
    }

    /** Also called for error pages: a missing model or an expired form stops the request before this middleware. */
    public static function apply(): void
    {
        $user = auth()->user();

        $lang = $user?->role === 'producer'
            ? ($user->lang ?? 'en')
            : ($user?->lang ?? session('lang') ?? 'uz');

        // A search result opens in its own language; a guest then stays in it, a user's saved language does not change.
        $wanted = request()->query('lang');
        if (in_array($wanted, Seo::LANGS, true) && Seo::isTranslated()) {
            $lang = $wanted;
            if (! $user) {
                session(['lang' => $lang]);
            }
        }

        app()->setLocale($lang);
    }
}
