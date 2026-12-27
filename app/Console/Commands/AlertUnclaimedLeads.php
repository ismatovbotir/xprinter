<?php

namespace App\Console\Commands;

use App\Models\Lead;
use App\Models\User;
use App\Notifications\UnclaimedLeads;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class AlertUnclaimedLeads extends Command
{
    protected $signature = 'leads:alert-unclaimed';

    protected $description = 'Tell admins, once per request, about region requests no dealer accepted within 24 hours';

    public function handle(): int
    {
        $leads = Lead::where('type', 'region')->whereNull('company_id')->where('status', 'new')
            ->whereNull('unclaimed_notified_at')
            ->where('created_at', '<=', now()->subDay())
            ->oldest()->get();

        if ($leads->isNotEmpty()) {
            Lead::whereKey($leads->modelKeys())->update(['unclaimed_notified_at' => now()]);
            Notification::send(User::where('role', 'admin')->get(), new UnclaimedLeads($leads));
        }

        $this->info("Unclaimed requests: {$leads->count()}");

        return self::SUCCESS;
    }
}
