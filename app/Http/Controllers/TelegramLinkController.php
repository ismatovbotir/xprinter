<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TelegramLinkController extends Controller
{
    /** Polled by the QR card so the page updates itself once the bot has linked the chat. */
    public function status(Request $request): JsonResponse
    {
        return response()->json(['connected' => (bool) $request->user()->telegram_chat_id]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->user()->update(['telegram_chat_id' => null]);

        return back()->with('success', __('telegram_link.disconnected'));
    }
}
