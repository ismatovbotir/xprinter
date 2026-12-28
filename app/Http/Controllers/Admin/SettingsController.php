<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Services\TelegramBotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(): View
    {
        $settings = SiteSetting::current();

        return view('admin.settings.edit', compact('settings') + [
            'botReady' => app(TelegramBotService::class)->isConfigured(),
            'mailReady' => ! in_array(config('mail.default'), ['log', 'array'], true),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'phone'                => 'nullable|string|max:50',
            'telegram'             => 'nullable|string|max:100',
            'whatsapp'             => 'nullable|string|max:50',
            'email'                => 'nullable|email|max:255',
            'address'              => 'nullable|string|max:500',
            'work_days'            => 'nullable|array',
            'work_days.*'          => 'in:' . implode(',', array_keys(SiteSetting::WEEK_DAYS)),
            'work_time_from'       => 'nullable|string|max:10',
            'work_time_to'         => 'nullable|string|max:10',
            'usd_rate'             => 'nullable|integer|min:' . SiteSetting::USD_RATE_MIN . '|max:' . SiteSetting::USD_RATE_MAX,
        ]);

        SiteSetting::current()->update([
            ...$request->only([
                'phone', 'telegram', 'whatsapp', 'email', 'address',
                'work_time_from', 'work_time_to',
                'usd_rate',
            ]),
            'work_days' => $request->input('work_days', []),
        ]);

        SiteSetting::forgetCache();

        return redirect()->route('admin.settings.edit')
            ->with('success', "Sozlamalar saqlandi");
    }

    /** The switches of Telegram and email notifications. */
    public function notifications(Request $request, string $channel): RedirectResponse
    {
        $on = $request->boolean('on');
        SiteSetting::current()->update(["notify_{$channel}" => $on]);
        SiteSetting::forgetCache();
        activity('settings')->causedBy($request->user())->withProperties([$channel => $on])->log('notifications switched');

        return redirect()->route('admin.settings.edit')
            ->with('success', ($channel === 'mail' ? 'Email' : 'Telegram').' xabarnomalari '.($on ? 'yoqildi' : "o'chirildi"));
    }

    /** The rate window in the admin header. */
    public function updateRate(Request $request): RedirectResponse
    {
        $rate = SiteSetting::parseUsdRate($request->string('usd_rate')->value());

        if (!$rate) {
            return back()->withInput($request->only('usd_rate'))->withErrors([
                'usd_rate' => "Kurs 1 000 dan 1 000 000 gacha butun son bo'lishi kerak.",
            ], 'usdRate');
        }

        SiteSetting::saveUsdRate($rate);

        return back()->with('success', 'Platforma kursi saqlandi: 1 USD = ' . \App\Services\Pricing::format($rate) . " so'm");
    }

    public function setTelegramWebhook(TelegramBotService $bot): JsonResponse
    {
        if (!$bot->isConfigured()) {
            return response()->json([
                'ok'      => false,
                'message' => "TELEGRAM_BOT_TOKEN .env faylida sozlanmagan. @BotFather orqali token oling va uni .env fayliga qo'shing.",
            ]);
        }

        $url = route('telegram.webhook');

        if (!str_starts_with($url, 'https://')) {
            return response()->json([
                'ok'      => false,
                'message' => "Telegram webhook faqat HTTPS manzillarni qabul qiladi. Hozirgi manzil: {$url}",
            ]);
        }

        $secret = config('services.telegram.webhook_secret');
        $result = $bot->setWebhook($url, $secret);

        if ($result['ok'] ?? false) {
            return response()->json([
                'ok'      => true,
                'message' => "Webhook muvaffaqiyatli o'rnatildi: {$url}",
            ]);
        }

        return response()->json([
            'ok'      => false,
            'message' => 'Telegram xato qaytardi: ' . ($result['description'] ?? "noma'lum xato"),
        ]);
    }
}
