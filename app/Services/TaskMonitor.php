<?php

namespace App\Services;

use App\Models\MonitoredTask;
use Cron\CronExpression;
use Illuminate\Console\Events\ScheduledBackgroundTaskFinished;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskSkipped;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Console\Scheduling\Event as ScheduledEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;

/** Remembers the last run of every cron task and says what is late or broken (/admin/tasks). */
class TaskMonitor
{
    public const TELEGRAM = 'telegram:send';

    /** What each command does, for the admin. A command that is not here is shown by its name. */
    private const TITLES = [
        'queue:work' => 'Telegram va email xabarlarini yuborish',
        'app:optimize-caches' => 'Sayt keshini yangilash',
        'backup:clean' => "Eski zaxira nusxalarini o'chirish",
        'backup:run' => 'Zaxira nusxasini olish',
        'backup:monitor' => 'Zaxira nusxasini tekshirish',
        'activitylog:clean' => 'Audit logni tozalash',
        'reports:dealer-daily' => 'Dilerlarga kunlik hisobot',
        'rates:ask-admin' => 'Sizdan dollar kursini so\'rash',
        'subscription:remind' => 'Obuna muddati haqida eslatma',
        'leads:remind-waiting' => "Javobsiz so'rovlar haqida eslatma",
        'leads:alert-unclaimed' => "Hech kim olmagan so'rovlar haqida xabar",
        'rates:notify-expired' => 'Diler kursi eskirgani haqida xabar',
    ];

    public static function listen(): void
    {
        Event::listen(ScheduledTaskStarting::class, fn ($e) => self::record($e->task, ['seen_at' => now(), 'started_at' => now()]));
        Event::listen(ScheduledTaskSkipped::class, fn ($e) => self::record($e->task, ['seen_at' => now()]));
        Event::listen(ScheduledTaskFinished::class, function ($e) {
            // In the background it has only been launched; a non-zero code is followed by ScheduledTaskFailed.
            if (! $e->task->runInBackground && ! $e->task->exitCode) {
                self::record($e->task, ['ok_at' => now(), 'seconds' => $e->runtime]);
            }
        });
        Event::listen(ScheduledBackgroundTaskFinished::class, fn ($e) => self::record($e->task, $e->task->exitCode
            ? ['failed_at' => now(), 'error' => "Exit code {$e->task->exitCode}"]
            : ['ok_at' => now()]));
        Event::listen(ScheduledTaskFailed::class, fn ($e) => self::record($e->task, [
            'failed_at' => now(), 'error' => self::clean($e->exception->getMessage()),
        ]));
    }

    public static function telegram(?string $error): void
    {
        self::save(self::TELEGRAM, $error === null ? ['ok_at' => now()] : ['failed_at' => now(), 'error' => self::clean($error)]);
    }

    private static function record(ScheduledEvent $task, array $data): void
    {
        self::save(self::name($task), $data);
    }

    /** The monitor must never break the task it watches. */
    private static function save(string $name, array $data): void
    {
        rescue(fn () => MonitoredTask::updateOrCreate(['name' => $name], $data), report: false);
    }

    /** "'/usr/bin/php' 'artisan' backup:run --x" → "backup:run" */
    private static function name(ScheduledEvent $task): string
    {
        $command = preg_replace('/^.*?artisan[\'"]?\s+/', '', (string) $task->command);

        return mb_substr(Str::before($command, ' ') ?: $task->getSummaryForDisplay(), 0, 100);
    }

    /** One short line without the bot token, which is part of Telegram's addresses. */
    public static function clean(string $error): string
    {
        $line = preg_replace('~bot\d+:[\w-]+~', 'bot***', Str::before(trim($error), "\n"));
        $token = (string) config('services.telegram.bot_token');

        return mb_substr($token === '' ? $line : str_replace($token, '***', $line), 0, 500);
    }

    /**
     * @return Collection<int, array{name: string, title: string, state: string, row: ?MonitoredTask, next: Carbon}>
     *                                                                                                                state: ok / running / failed / late / waiting (not run since the monitor was installed)
     */
    public function tasks(): Collection
    {
        app(Kernel::class)->bootstrap();   // a web request doesn't load routes/console.php by itself
        $rows = MonitoredTask::all()->keyBy('name');

        return collect(app(Schedule::class)->events())->map(function (ScheduledEvent $e) use ($rows) {
            $name = self::name($e);
            $row = $rows->get($name);

            return [
                'name' => $name, 'title' => self::TITLES[$name] ?? $name, 'row' => $row,
                'state' => $this->state($e, $row), 'next' => Carbon::instance($e->nextRunDate()),
            ];
        })->sortBy(fn ($t) => [array_search($t['state'], ['failed', 'late', 'running', 'waiting', 'ok'], true), $t['next']])->values();
    }

    private function state(ScheduledEvent $e, ?MonitoredTask $row): string
    {
        if (! $row) {
            return 'waiting';
        }
        if ($row->isFailing()) {
            return 'failed';
        }

        $zone = $e->timezone ?: config('app.timezone');
        $due = Carbon::instance((new CronExpression($e->expression))->getPreviousRunDate(now($zone), 0, true, (string) (is_string($zone) ? $zone : $zone->getName())));
        // Five minutes of grace: a long task before it in the same minute delays the start.
        if (($row->seen_at === null || $row->seen_at->lt($due)) && $due->lt(now()->subMinutes(5))) {
            return 'late';
        }

        return $row->started_at && (! $row->ok_at || $row->ok_at->lt($row->started_at)) ? 'running' : 'ok';
    }

    /** When cron last reached any task; it runs every minute, so silence means that it stopped. */
    public function cronSeenAt(): ?Carbon
    {
        $seen = MonitoredTask::max('seen_at');

        return $seen ? Carbon::parse($seen) : null;
    }

    public function cronAlive(): bool
    {
        return (bool) $this->cronSeenAt()?->gt(now()->subMinutes(5));
    }

    /** @return array{count: int, oldest: ?Carbon} messages waiting to be sent */
    public function queue(): array
    {
        if (config('queue.default') !== 'database') {
            return ['count' => 0, 'oldest' => null];
        }
        $jobs = DB::table(config('queue.connections.database.table', 'jobs'));
        $oldest = (clone $jobs)->min('created_at');

        return ['count' => $jobs->count(), 'oldest' => $oldest ? Carbon::createFromTimestamp($oldest) : null];
    }

    /** @return Collection<int, array{uuid: string, name: string, error: string, at: Carbon}> newest 50 */
    public function failedJobs(): Collection
    {
        return DB::table('failed_jobs')->latest('id')->limit(50)->get()->map(fn ($job) => [
            'uuid' => $job->uuid,
            'name' => class_basename(json_decode($job->payload, true)['displayName'] ?? '—'),
            'error' => self::clean($job->exception),
            'at' => Carbon::parse($job->failed_at),
        ]);
    }

    /** For the dashboard. */
    public function problems(): int
    {
        return ($this->cronAlive() ? $this->tasks()->whereIn('state', ['failed', 'late'])->count() : 1)
            + DB::table('failed_jobs')->count()
            + (int) (bool) MonitoredTask::firstWhere('name', self::TELEGRAM)?->isFailing();
    }
}
