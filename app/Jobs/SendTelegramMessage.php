<?php

namespace App\Jobs;

use App\Services\TelegramBotService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** An alert to a chat that is not a user account (the admin chat in TELEGRAM_CHAT_ID). Sent by cron, see routes/console.php. */
class SendTelegramMessage implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $chatId, public string $text) {}

    public function handle(TelegramBotService $bot): void
    {
        // Plain text with buyer input; sent in HTML mode, so it must be escaped.
        $bot->sendMessage($this->chatId, htmlspecialchars($this->text, ENT_NOQUOTES));
    }
}
