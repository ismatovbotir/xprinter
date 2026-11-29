<?php

namespace App\Notifications;

use App\Notifications\Channels\TelegramChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Email when the user has a real address, Telegram when they linked a chat.
 * Queued: production runs `php artisan queue:work`; with QUEUE_CONNECTION=sync it sends inline.
 */
abstract class BaseNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function via(object $notifiable): array
    {
        $channels = [];

        // Telegram-registered clients get a placeholder address; never mail it.
        if ($notifiable->email && ! str_ends_with($notifiable->email, '@telegram.xprinter.uz')) {
            $channels[] = 'mail';
        }
        if ($notifiable->telegram_chat_id) {
            $channels[] = TelegramChannel::class;
        }

        return $channels;
    }

    abstract public function toTelegram(object $notifiable): string;
}
