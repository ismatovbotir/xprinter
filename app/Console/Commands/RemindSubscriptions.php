<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Notifications\SubscriptionNotice;
use App\Services\Billing;
use App\Services\Pricing;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class RemindSubscriptions extends Command
{
    protected $signature = 'subscription:remind';

    protected $description = 'Tell owners that their free or paid period ends in 7, 3 or 1 days, or has ended';

    public function handle(): int
    {
        $sent = 0;

        Company::where('status', 'approved')->whereNotNull('trial_started_at')->each(function (Company $company) use (&$sent) {
            $expired = ! $company->subscriptionActive();
            $days = $company->daysLeft();
            $stage = $expired ? 'expired' : collect([1, 3, 7])->first(fn (int $limit) => $days <= $limit);
            if (! $stage) {
                return;
            }

            // One message per stage of this period; a payment moves the date, so the next period starts anew.
            $key = $company->activeUntil()->toDateString().':'.$stage;
            if ($company->subscription_notice === $key) {
                return;
            }

            $company->forceFill(['subscription_notice' => $key])->saveQuietly();
            // The reminder comes with a bill for one month, unless one is already waiting.
            $bill = $company->invoices()->where('status', 'open')->first() ?? Billing::issue($company, 1, notify: false);
            Notification::send(
                $company->users()->where('role', 'owner')->get(),
                new SubscriptionNotice($expired ? 'expired' : 'ending', $company->activeUntil()->format('d.m.Y'), $days,
                    ['number' => $bill->number, 'months' => $bill->months, 'sum' => Pricing::format($bill->amount)]),
            );
            $sent++;
        });

        $this->info("Subscription messages: {$sent}");

        return self::SUCCESS;
    }
}
