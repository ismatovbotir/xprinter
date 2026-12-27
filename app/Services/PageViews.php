<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Daily visit counter for product and dealer pages. Counts a page once per visitor session
 * per day; bots and platform staff (admin, producer, dealers) are not counted.
 */
class PageViews
{
    public const TIMEZONE = 'Asia/Tashkent';

    /** A real visitor: not a bot and not platform staff (admin, producer, dealers). */
    public static function countable(Request $request): bool
    {
        $user = $request->user();
        $agent = (string) $request->userAgent();

        return (! $user || $user->isClient()) && $agent !== ''
            && ! preg_match('/bot|crawl|spider|slurp|preview|facebookexternalhit|curl|wget|python|headless|lighthouse/i', $agent);
    }

    public static function record(Request $request, string $type, int|string $subjectId): void
    {
        if (! self::countable($request)) {
            return;
        }

        $date = now(self::TIMEZONE)->toDateString();
        $seen = $request->session()->get('page_views', []);
        // Keep only today's marks so the session stays small.
        $today = ($seen['date'] ?? null) === $date ? $seen['pages'] : [];
        if (in_array("{$type}:{$subjectId}", $today, true)) {
            return;
        }
        $request->session()->put('page_views', ['date' => $date, 'pages' => [...$today, "{$type}:{$subjectId}"]]);

        // A failed counter must never break the page.
        rescue(fn () => DB::table('page_views')->upsert(
            [['type' => $type, 'subject_id' => (string) $subjectId, 'date' => $date, 'views' => 1]],
            ['type', 'subject_id', 'date'],
            ['views' => DB::raw('page_views.views + 1')],
        ));
    }
}
