<?php

namespace App\Notifications;

use App\Models\SiteSetting;
use App\Notifications\Channels\TelegramChannel;
use App\Services\PageViews;
use App\Services\Pricing;

/** Every morning: is the platform USD rate still right? Answered with buttons (see TelegramRateDialog). */
class AskPlatformRate extends BaseNotification
{
    public function via(object $notifiable): array
    {
        return $notifiable->telegram_chat_id ? [TelegramChannel::class] : [];
    }

    public function toTelegram(object $notifiable): string
    {
        $rate = Pricing::usdRate();
        $checked = SiteSetting::current()->usd_rate_checked_at?->timezone(PageViews::TIMEZONE)->format('d.m.Y H:i');

        return "💱 Bugungi dollar kursi\n\n"
            .($rate ? 'Platforma kursi: 1 USD = '.Pricing::format($rate)." so'm" : 'Platforma kursi belgilanmagan.')
            .($rate && $checked ? "\nOxirgi tekshiruv: {$checked}" : '')
            ."\n\n".($rate ? 'Shu kurs qolsinmi yoki yangisini kiritasizmi?' : 'Kursni kiriting.');
    }

    public function telegramExtra(): array
    {
        $rate = Pricing::usdRate();

        return ['reply_markup' => json_encode(['inline_keyboard' => array_values(array_filter([
            $rate ? [['text' => '✅ Qoldirish: '.Pricing::format($rate), 'callback_data' => "rate:keep:{$rate}"]] : null,
            [['text' => '✏️ Yangi kurs kiritish', 'callback_data' => 'rate:edit']],
        ]))])];
    }
}
