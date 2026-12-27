<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\AskPlatformRate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class AskAdminsForRate extends Command
{
    protected $signature = 'rates:ask-admin';

    protected $description = 'Ask admins in Telegram to update the platform USD rate or keep it';

    public function handle(): int
    {
        $admins = User::where('role', 'admin')->whereNotNull('telegram_chat_id')->get();
        Notification::send($admins, new AskPlatformRate);

        $this->info("Asked: {$admins->count()}");

        return self::SUCCESS;
    }
}
