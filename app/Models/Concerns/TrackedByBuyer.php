<?php

namespace App\Models\Concerns;

use App\Jobs\SendTelegramMessage;
use App\Models\User;
use App\Services\TelegramBotService;
use Illuminate\Support\Str;

/**
 * A request the buyer can follow without an account: whoever has the link sees it, so the token is long and random.
 *
 * @property string|null $token
 * @property string $lang language of the buyer's messages
 * @property string|null $telegram_chat_id
 */
trait TrackedByBuyer
{
    protected static function bootTrackedByBuyer(): void
    {
        static::creating(function (self $request) {
            $request->token ??= Str::random(32);
            $request->lang ??= in_array(app()->getLocale(), ['uz', 'ru', 'en'], true) ? app()->getLocale() : 'uz';
            // A buyer already registered in the bot (Telegram confirmed the number) gets updates without another step.
            $request->telegram_chat_id ??= User::where('role', 'client')->where('phone', $request->phone)->value('telegram_chat_id');
        });
    }

    /** "№ 15" or "S-7K4P2Q". */
    abstract public function number(): string;

    public static function findByToken(string $token): ?static
    {
        return strlen($token) === 32 ? static::where('token', $token)->first() : null;
    }

    public function trackUrl(): ?string
    {
        return $this->token ? route('requests.show', $this->token) : null;
    }

    /** Opens the bot and connects the chat to this request; null when the bot is not set up. */
    // No link while the messages are switched off: it promises one with every answer.
    public function telegramUrl(): ?string
    {
        $bot = $this->token && \App\Models\SiteSetting::notifies('telegram') ? app(TelegramBotService::class)->username() : null;

        return $bot ? "https://t.me/{$bot}?start=r_{$this->token}" : null;
    }

    /** Message to the buyer in their language, when they connected Telegram. $key: track.tg.*; lines are added as they are. */
    public function tellBuyer(string $key, array $replace = [], ?string ...$lines): void
    {
        if (! $this->telegram_chat_id || ! $this->token) {
            return;
        }

        SendTelegramMessage::dispatch($this->telegram_chat_id, implode("\n\n", array_filter([
            __("track.tg.{$key}", $replace + ['number' => $this->number()], $this->lang), ...$lines, $this->trackUrl(),
        ])));
    }
}
