<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** An owner works in the cabinet, and applies for the company, only after connecting Telegram (User::mustConnectTelegram). */
class TelegramConnected
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->mustConnectTelegram()) {
            return $request->expectsJson()
                ? response()->json(['message' => __('telegram_link.required')], 403)
                : redirect()->route('marketplace.telegram');
        }

        return $next($request);
    }
}
