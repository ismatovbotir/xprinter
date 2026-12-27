<?php

namespace App\Notifications\Channels;

use App\Services\TelegramBotService;
use Illuminate\Notifications\Notification;

/** Sends a notification's toTelegram() text to the user's linked Telegram chat. */
class TelegramChannel
{
    public function __construct(private TelegramBotService $bot) {}

    public function send(object $notifiable, Notification $notification): void
    {
        $chatId = $notifiable->telegram_chat_id ?? null;

        if (! $chatId || ! $this->bot->isConfigured() || ! method_exists($notification, 'toTelegram')) {
            return;
        }

        // Messages are sent as HTML but contain only plain text, some of it typed by buyers:
        // unescaped, a "<" would make Telegram refuse the whole message.
        $this->bot->sendMessage($chatId, htmlspecialchars($notification->toTelegram($notifiable), ENT_NOQUOTES),
            method_exists($notification, 'telegramExtra') ? $notification->telegramExtra() : []);
    }
}
