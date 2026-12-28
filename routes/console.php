<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Warm config/route/view caches every night at midnight
Schedule::command('app:optimize-caches')->daily();

// Backups (spatie/laravel-backup): prune old archives, then take a fresh DB + storage snapshot.
// Destination disks and retention live in config/backup.php (BACKUP_* env vars).
Schedule::command('backup:clean')->dailyAt('01:30');
Schedule::command('backup:run')->dailyAt('02:00');
Schedule::command('backup:monitor')->dailyAt('08:00');

// Keep the audit log bounded (spatie/laravel-activitylog, days in config/activitylog.php)
Schedule::command('activitylog:clean')->weekly();

// Yesterday's visits and requests to every active dealer's owner
Schedule::command('reports:dealer-daily')->dailyAt('09:00')->timezone('Asia/Tashkent')->withoutOverlapping();

// Every morning the bot asks admins to update the platform USD rate or keep it
Schedule::command('rates:ask-admin')->dailyAt('10:00')->timezone('Asia/Tashkent')->withoutOverlapping();

// The free or paid period ends in 7, 3 or 1 days, or has ended: one message each to the owner
Schedule::command('subscription:remind')->dailyAt('09:30')->timezone('Asia/Tashkent')->withoutOverlapping();

// Region requests no dealer took within 24 hours: one message to admins, in working hours
Schedule::command('leads:remind-waiting')->hourly()->between('9:00', '20:00')->timezone('Asia/Tashkent')->withoutOverlapping();
Schedule::command('leads:alert-unclaimed')->hourly()->between('9:00', '20:00')->timezone('Asia/Tashkent')->withoutOverlapping();

// One message to the owner when the company's own USD rate expires
Schedule::command('rates:notify-expired')->everyFiveMinutes()->withoutOverlapping(5);

// Sends every queued notification (Telegram and email) once a minute, so the server needs only the
// cron line for schedule:run and no permanent queue worker. The lock expires after 5 minutes in case a run is killed.
Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
    ->everyMinute()->withoutOverlapping(5)->runInBackground();
