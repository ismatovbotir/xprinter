<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\ServiceRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cookie;

/** Purchase and service requests from the buyer's side. An encrypted cookie remembers the ones sent from this browser. */
class BuyerRequests
{
    public const COOKIE = 'xp_requests';

    private const KEEP = 10;

    public static function find(string $token): Lead|ServiceRequest|null
    {
        return Lead::findByToken($token) ?? ServiceRequest::findByToken($token);
    }

    public static function remember(Lead|ServiceRequest $item): void
    {
        $tokens = array_slice(array_unique([$item->token, ...self::tokens(request())]), 0, self::KEEP);
        Cookie::queue(Cookie::make(self::COOKIE, implode(',', $tokens), 60 * 24 * 180, httpOnly: true, sameSite: 'lax'));
    }

    /** @return Collection<int, Lead|ServiceRequest> newest first */
    public static function fromBrowser(Request $request): Collection
    {
        $tokens = self::tokens($request);
        if (! $tokens) {
            return collect();
        }

        return collect(Lead::with(['product', 'company'])->whereIn('token', $tokens)->get()->all())
            ->concat(ServiceRequest::with(['product', 'company'])->whereIn('token', $tokens)->get()->all())
            ->sortByDesc('created_at')->values();
    }

    /** @return string[] */
    private static function tokens(Request $request): array
    {
        $value = $request->cookie(self::COOKIE);

        return is_string($value) ? array_values(array_filter(explode(',', $value), fn ($t) => preg_match('/^[A-Za-z0-9]{32}$/', $t))) : [];
    }
}
