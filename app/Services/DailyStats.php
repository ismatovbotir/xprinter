<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Anonymous daily totals for the admin statistics page. Only counters are stored: no IP address,
 * no user, no session. Bots and platform staff are not counted (PageViews::countable()).
 */
class DailyStats
{
    /** Host fragment => source name. Checked in this order. */
    private const SOURCES = [
        'google' => ['google.'],
        'yandex' => ['yandex.', 'ya.ru'],
        'telegram' => ['telegram', 't.me'],
        'instagram' => ['instagram.'],
        'facebook' => ['facebook.', 'fb.com'],
        'youtube' => ['youtube.', 'youtu.be'],
        'ai' => ['chatgpt.', 'openai.', 'claude.ai', 'perplexity.', 'copilot.'],
    ];

    /** Public page: which part of the site was opened; the first page of a visit also gives source, device, language. */
    public static function visit(Request $request, string $section): void
    {
        if (! PageViews::countable($request)) {
            return;
        }

        if (self::firstToday($request, 'visit')) {
            self::add('visit', 'all');
            self::add('source', self::source($request));
            self::add('device', self::device((string) $request->userAgent()));
            self::add('lang', app()->getLocale());
        }

        self::once($request, 'section', $section);
    }

    /** What people look for. $area: 'search' (catalog) or 'help' (support, drivers). */
    public static function search(Request $request, string $area, string $term, int $found): void
    {
        $term = Str::limit(Str::squish(mb_strtolower($term)), 60, '');

        // Phone numbers and emails typed into the search box are personal data.
        if (mb_strlen($term) < 2 || str_contains($term, '@') || preg_match_all('/\d/', $term) >= 7 || ! PageViews::countable($request)) {
            return;
        }

        // Invented words must not fill the table.
        if (RateLimiter::attempt('stats-search:'.$request->ip(), 40, fn () => true, 3600)) {
            self::once($request, $found > 0 ? $area : $area.'_empty', $term);
        }
    }

    public static function download(Request $request, int $fileId): void
    {
        if (PageViews::countable($request)) {
            self::once($request, 'download', (string) $fileId);
        }
    }

    /** Which models people put side by side, as pairs. @param string[] $models */
    public static function compared(Request $request, array $models): void
    {
        if (! PageViews::countable($request)) {
            return;
        }
        sort($models);
        foreach ($models as $i => $one) {
            foreach (array_slice($models, $i + 1) as $two) {
                self::once($request, 'compare', Str::limit("{$one} + {$two}", 97));
            }
        }
    }

    public static function chat(string $channel, bool $answered, ?User $user): void
    {
        if (! $user || $user->isClient()) {
            self::add($answered ? 'chat' : 'chat_empty', $channel);
        }
    }

    private static function once(Request $request, string $metric, string $subject): void
    {
        if (self::firstToday($request, "{$metric}:{$subject}")) {
            self::add($metric, $subject);
        }
    }

    /** A counter that fails must never break the page. */
    private static function add(string $metric, string $subject): void
    {
        rescue(fn () => DB::table('daily_stats')->upsert(
            [['metric' => $metric, 'subject' => $subject, 'date' => now(PageViews::TIMEZONE)->toDateString(), 'total' => 1]],
            ['metric', 'subject', 'date'],
            ['total' => DB::raw('daily_stats.total + 1')],
        ));
    }

    private static function firstToday(Request $request, string $mark): bool
    {
        $date = now(PageViews::TIMEZONE)->toDateString();
        $seen = $request->session()->get('daily_stats', []);
        $marks = ($seen['date'] ?? null) === $date ? $seen['marks'] : [];
        if (in_array($mark, $marks, true) || count($marks) >= 100) {
            return false;
        }
        $request->session()->put('daily_stats', ['date' => $date, 'marks' => [...$marks, $mark]]);

        return true;
    }

    /** ?utm_source= wins over the referring site; only known names are kept. */
    private static function source(Request $request): string
    {
        $utm = $request->query('utm_source');
        if (is_string($utm) && $utm !== '') {
            $utm = mb_strtolower($utm);

            return array_key_exists($utm, self::SOURCES) ? $utm : 'other';
        }

        $host = mb_strtolower((string) parse_url((string) $request->headers->get('referer'), PHP_URL_HOST));
        if ($host === '' || $host === $request->getHost()) {
            return 'direct';
        }

        foreach (self::SOURCES as $name => $parts) {
            if (Str::contains($host, $parts)) {
                return $name;
            }
        }

        return 'other';
    }

    private static function device(string $agent): string
    {
        return match (true) {
            (bool) preg_match('/ipad|tablet/i', $agent) => 'tablet',
            (bool) preg_match('/mobi|android|iphone/i', $agent) => 'mobile',
            default => 'desktop',
        };
    }
}
