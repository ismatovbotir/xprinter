<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\TelegramBotService;
use App\Services\TaskMonitor;
use Illuminate\Console\Command;

/** Why does the bot not answer? Reads only, prints no secrets. */
class CheckTelegram extends Command
{
    protected $signature = 'telegram:check';

    protected $description = 'Show why the Telegram bot does not answer: token, webhook, last error, linked admins';

    public function handle(TelegramBotService $bot): int
    {
        if (! $bot->isConfigured()) {
            return $this->problem('TELEGRAM_BOT_TOKEN is empty or still the placeholder. Fill it in .env, then run php artisan optimize:clear.');
        }
        if (! $info = $bot->webhookInfo()) {
            return $this->problem('Telegram does not accept the token, or this server cannot reach api.telegram.org.');
        }

        $expected = route('telegram.webhook');
        $this->line('Webhook in Telegram: '.(($info['url'] ?? '') ?: 'none'));
        $this->line("Address of this site: {$expected}");
        $this->line('Waiting messages: '.($info['pending_update_count'] ?? 0));

        if (! empty($info['last_error_date'])) {
            $this->line('Last error: '.date('d.m.Y H:i', $info['last_error_date']).' UTC, '.TaskMonitor::clean((string) ($info['last_error_message'] ?? '')));
        }

        $admins = User::where('role', 'admin')->get(['id', 'telegram_chat_id']);
        $this->line("Admins linked to the bot: {$admins->whereNotNull('telegram_chat_id')->count()} of {$admins->count()}");

        if (($info['url'] ?? '') !== $expected) {
            return $this->problem('Telegram sends messages to another address or nowhere. Run php artisan telegram:webhook:set.');
        }
        if (! config('services.telegram.webhook_secret') && ! app()->environment('local', 'testing')) {
            return $this->problem('TELEGRAM_WEBHOOK_SECRET is empty, so every message is refused with 403. Fill it in .env, run php artisan optimize:clear and php artisan telegram:webhook:set.');
        }
        if (! empty($info['last_error_date']) && $info['last_error_date'] > now()->subHour()->timestamp) {
            return $this->problem(match (true) {
                str_contains($info['last_error_message'] ?? '', '403') => 'The site refuses the messages: the secret in Telegram is not the one in .env. Run php artisan telegram:webhook:set.',
                str_contains($info['last_error_message'] ?? '', '500') => 'The site fails on a message. Run php artisan migrate --force and look at the end of storage/logs/laravel.log.',
                default => 'Telegram could not deliver a message in the last hour, see the last error above.',
            });
        }

        $this->info('Everything looks right.');

        return self::SUCCESS;
    }

    private function problem(string $text): int
    {
        $this->error($text);

        return self::FAILURE;
    }
}
