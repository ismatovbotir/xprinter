<?php

namespace App\Http\Middleware;

use App\Services\DailyStats;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Counts successfully opened public pages for the admin statistics. */
class CountVisit
{
    /** Route name pattern => section. The first match wins. */
    private const SECTIONS = [
        'home' => 'home',
        'products.show' => 'product',
        'catalog*' => 'catalog',
        'compare' => 'compare',
        'solutions.*' => 'solutions',
        'partners.show' => 'partner',
        'partners.*' => 'partners',
        'support.drivers.index' => 'drivers',
        'support.drivers.show' => 'drivers',
        'support.service' => 'service',
        'support.index' => 'support',
        'support.show' => 'support',
        'support.type' => 'support',
        'about' => 'about',
        'contact' => 'contact',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethod('GET') && $response->getStatusCode() === 200 && $request->hasSession()) {
            foreach (self::SECTIONS as $pattern => $section) {
                if ($request->routeIs($pattern)) {
                    rescue(fn () => DailyStats::visit($request, $section));
                    break;
                }
            }
        }

        return $response;
    }
}
