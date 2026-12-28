<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MonitoredTask;
use App\Services\TaskMonitor;
use App\Services\TelegramBotService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Background work of the site: cron tasks, messages waiting or not sent, the Telegram bot. */
class TaskMonitorController extends Controller
{
    public function index(TaskMonitor $monitor, TelegramBotService $bot): View
    {
        return view('admin.tasks.index', [
            'tasks' => $monitor->tasks(),
            'cronAlive' => $monitor->cronAlive(),
            'cronSeenAt' => $monitor->cronSeenAt(),
            'queue' => $monitor->queue(),
            'failed' => $monitor->failedJobs(),
            'failedCount' => DB::table('failed_jobs')->count(),
            'telegram' => MonitoredTask::firstWhere('name', TaskMonitor::TELEGRAM),
            'webhook' => $bot->webhookState(),
        ]);
    }

    /** Back into the queue; cron sends it within a minute. */
    public function retry(string $uuid): RedirectResponse
    {
        $this->findOrFail($uuid);
        Artisan::call('queue:retry', ['id' => [$uuid]]);

        return back()->with('success', 'Xabar qayta navbatga qo\'yildi');
    }

    public function forget(string $uuid): RedirectResponse
    {
        $this->findOrFail($uuid);
        Artisan::call('queue:forget', ['id' => $uuid]);

        return back()->with('success', "Xabar ro'yxatdan o'chirildi");
    }

    private function findOrFail(string $uuid): void
    {
        abort_unless(DB::table('failed_jobs')->where('uuid', $uuid)->exists(), 404);
    }
}
