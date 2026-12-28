<?php

namespace App\Http\Controllers;

use App\Services\Leads;
use App\Services\TelegramAccountOffer;
use App\Services\TelegramBotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TelegramLinkController extends Controller
{
    /** The owner's step after sign-up: nothing else opens until Telegram is connected. */
    public function show(Request $request, TelegramBotService $bot): View|RedirectResponse
    {
        $user = $request->user();

        return $user->mustConnectTelegram()
            ? view('marketplace.telegram', ['user' => $user, 'ready' => (bool) $bot->username()])
            : redirect($user->redirectPath());
    }

    /** Polled by the QR card so the page updates itself once the bot has linked the chat. */
    public function status(Request $request): JsonResponse
    {
        return response()->json(['connected' => (bool) $request->user()->telegram_chat_id]);
    }

    /** The number the bot will compare with the one shared in Telegram; the window opens again with the QR code. */
    public function phone(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('telegramPhone', ['tg_phone' => ['required', 'string', 'max:30']], [], ['tg_phone' => __('telegram_link.phone')]);
        $phone = Leads::normalizePhone($data['tg_phone']);
        if (! $phone) {
            return back()->withInput()->withErrors(['tg_phone' => __('telegram_link.phone_invalid')], 'telegramPhone');
        }

        $user = $request->user();
        $user->update(['phone' => $phone]);
        if ($user->wasChanged('phone')) {
            TelegramAccountOffer::send($user);
        }

        return back()->with('telegram_open', true);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->user()->update(['telegram_chat_id' => null]);

        return back()->with('success', __('telegram_link.disconnected'));
    }
}
