<?php

namespace App\Console\Commands;

use App\Models\Rate;
use App\Notifications\CompanyRateExpired;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class NotifyExpiredRates extends Command
{
    protected $signature = 'rates:notify-expired';

    protected $description = 'Tell company owners, once per period, that their own USD rate has expired';

    public function handle(): int
    {
        $sent = 0;

        Rate::query()
            ->where('expires_at', '<=', now())
            ->whereNull('expired_notified_at')
            ->whereHas('company', fn ($q) => $q->where('status', 'approved'))
            ->with('company')
            ->get()
            ->each(function (Rate $rate) use (&$sent) {
                // Claimed in one statement: no second message from a parallel run, none if just renewed.
                $claimed = Rate::whereKey($rate->id)->where('expires_at', '<=', now())
                    ->whereNull('expired_notified_at')->update(['expired_notified_at' => now()]);
                if (! $claimed) {
                    return;
                }

                Notification::send($rate->company->users()->where('role', 'owner')->get(), new CompanyRateExpired($rate->rate));
                $sent++;
            });

        $this->info("Expired rates: {$sent}");

        return self::SUCCESS;
    }
}
