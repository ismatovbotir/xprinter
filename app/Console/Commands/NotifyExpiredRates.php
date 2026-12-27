<?php

namespace App\Console\Commands;

use App\Models\Rate;
use App\Notifications\CompanyRateExpired;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class NotifyExpiredRates extends Command
{
    protected $signature = 'rates:notify-expired';

    protected $description = 'Return prices with an expired own USD rate to the platform rate and tell the owner once';

    public function handle(): int
    {
        $sent = 0;

        Rate::query()
            ->where('expires_at', '<=', now())
            ->whereNull('expired_notified_at')
            ->with('company')
            ->get()
            ->each(function (Rate $rate) use (&$sent) {
                // Claimed in one statement: no second message from a parallel run, none if just renewed.
                $claimed = Rate::whereKey($rate->id)->where('expires_at', '<=', now())
                    ->whereNull('expired_notified_at')->update(['expired_notified_at' => now()]);
                if (! $claimed) {
                    return;
                }

                // The own rate no longer counts: prices on the site move to the platform rate.
                $rate->refreshShowcase();

                if (! $rate->company->isApproved()) {
                    return;
                }

                Notification::send($rate->company->users()->where('role', 'owner')->get(), new CompanyRateExpired($rate->rate));
                $sent++;
            });

        $this->info("Expired rates: {$sent}");

        return self::SUCCESS;
    }
}
