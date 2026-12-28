<?php

namespace App\Jobs;

use App\Models\User;
use App\Services\TelegramAccountOffer;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Asks a buyer's chat whether the new cabinet with the same phone number is theirs. Sent by cron. */
class AskTelegramAccountOwner implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $accountId) {}

    public function handle(TelegramAccountOffer $offer): void
    {
        if ($account = User::find($this->accountId)) {
            $offer->ask($account);
        }
    }
}
