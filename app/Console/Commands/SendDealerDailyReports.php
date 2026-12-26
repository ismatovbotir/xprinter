<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Notifications\DealerDailyReport;
use App\Services\DealerDailyStats;
use App\Services\PageViews;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

class SendDealerDailyReports extends Command
{
    protected $signature = 'reports:dealer-daily {--date= : Day to report (Y-m-d, Tashkent time); yesterday by default}';

    protected $description = "Send every active dealer's owner a report on the day's visits and requests";

    public function handle(): int
    {
        $date = $this->option('date') ?: now(PageViews::TIMEZONE)->subDay()->toDateString();
        $sent = 0;

        Company::listed()->whereHas('users', fn ($q) => $q->where('role', 'owner')->where('daily_report', true))
            ->each(function (Company $company) use ($date, &$sent) {
                $stats = DealerDailyStats::for($company, $date);
                if (DealerDailyStats::isEmpty($stats)) {
                    return;
                }

                $owners = $company->users()->where('role', 'owner')->where('daily_report', true)->get();
                Notification::send($owners, new DealerDailyReport($stats));
                $sent += $owners->count();
            });

        $this->info("Reports for {$date}: {$sent}");

        return self::SUCCESS;
    }
}
