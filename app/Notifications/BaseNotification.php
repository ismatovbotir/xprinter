<?php

namespace App\Notifications;

use App\Models\SiteSetting;
use App\Notifications\Channels\TelegramChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Email when the user has a real address, Telegram when they linked a chat; each only if the super admin switched it on.
 * Queued: production runs `php artisan queue:work`; with QUEUE_CONNECTION=sync it sends inline.
 */
abstract class BaseNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function via(object $notifiable): array
    {
        return [...$this->mail($notifiable), ...$this->telegram($notifiable)];
    }

    /** For messages where one channel is enough: Telegram if it is possible, otherwise email. */
    protected function telegramOrMail(object $notifiable): array
    {
        return $this->telegram($notifiable) ?: $this->mail($notifiable);
    }

    protected function telegram(object $notifiable): array
    {
        return $notifiable->telegram_chat_id && SiteSetting::notifies('telegram') ? [TelegramChannel::class] : [];
    }

    private function mail(object $notifiable): array
    {
        // Telegram-registered clients get a placeholder address; never mail it.
        $real = $notifiable->email && ! str_ends_with($notifiable->email, '@telegram.xprinter.uz');

        return $real && SiteSetting::notifies('mail') ? ['mail'] : [];
    }

    abstract public function toTelegram(object $notifiable): string;
}
