<?php

namespace App\Console\Commands;

use App\Models\Lead;
use App\Notifications\LeadWaiting;
use App\Services\Leads;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class RemindAboutWaitingLeads extends Command
{
    protected $signature = 'leads:remind-waiting';

    protected $description = 'Requests to one dealer without a reaction: remind the dealer after 3 hours, offer the buyer other dealers after 24';

    public function handle(Leads $service): int
    {
        // Older ones are history: a first run must not wake up last year's requests.
        $waiting = Lead::unanswered()->with('company')->where('created_at', '>=', now()->subDays(7));

        $toDealer = (clone $waiting)->whereNull('reminded_at')->where('created_at', '<=', now()->subHours(3))->get();
        foreach ($toDealer as $lead) {
            $lead->forceFill(['reminded_at' => now()])->saveQuietly();
            Notification::send($service->recipients($lead->company, $lead), new LeadWaiting($lead));
        }

        $toBuyer = (clone $waiting)->whereNull('nudged_at')->whereNotNull('telegram_chat_id')
            ->where('created_at', '<=', now()->subHours(Lead::PASS_ON_HOURS))->get();
        foreach ($toBuyer as $lead) {
            $lead->forceFill(['nudged_at' => now()])->saveQuietly();
            $lead->tellBuyer('no_answer', ['dealer' => $lead->company->displayName()]);
        }

        $this->info("Dealers reminded: {$toDealer->count()}, buyers told: {$toBuyer->count()}");

        return self::SUCCESS;
    }
}
