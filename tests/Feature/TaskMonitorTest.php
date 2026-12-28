<?php

namespace Tests\Feature;

use App\Models\MonitoredTask;
use App\Services\TaskMonitor;
use App\Services\TelegramBotService;
use Illuminate\Console\Events\ScheduledBackgroundTaskFinished;
use Illuminate\Console\Events\ScheduledTaskFailed;
use Illuminate\Console\Events\ScheduledTaskFinished;
use Illuminate\Console\Events\ScheduledTaskSkipped;
use Illuminate\Console\Events\ScheduledTaskStarting;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class TaskMonitorTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    private function task(string $name): \Illuminate\Console\Scheduling\Event
    {
        return collect(app(Schedule::class)->events())->first(fn ($e) => str_contains($e->command, $name));
    }

    private function state(string $name): string
    {
        return app(TaskMonitor::class)->tasks()->firstWhere('name', $name)['state'];
    }

    public function test_states_follow_the_runs_of_cron(): void
    {
        $this->travelTo('2026-12-29 06:10:00');   // UTC; 11:10 in Tashkent
        $this->assertFalse(app(TaskMonitor::class)->cronAlive());
        $this->assertSame('waiting', $this->state('rates:ask-admin'));

        $ask = $this->task('rates:ask-admin');
        event(new ScheduledTaskStarting($ask));
        $this->assertSame('running', $this->state('rates:ask-admin'));
        $ask->exitCode = 0;
        event(new ScheduledTaskFinished($ask, 1.25));
        $this->assertSame('ok', $this->state('rates:ask-admin'));
        $this->assertSame(1.25, MonitoredTask::sole()->seconds);
        $this->assertTrue(app(TaskMonitor::class)->cronAlive());

        config(['services.telegram.bot_token' => '123:SECRET-x']);
        $this->travel(1)->minutes();
        event(new ScheduledTaskFailed($ask, new \Exception("cURL error for https://api.telegram.org/bot123:SECRET-x/getMe\n#0 trace")));
        $this->assertSame('failed', $this->state('rates:ask-admin'));
        $this->assertStringNotContainsString('SECRET', MonitoredTask::sole()->error);
        $this->travel(1)->minutes();
        event(new ScheduledTaskFinished($ask, 1));
        $this->assertSame('ok', $this->state('rates:ask-admin'));

        // Launched in the background: only the real end counts.
        $queue = $this->task('queue:work');
        event(new ScheduledTaskStarting($queue));
        event(new ScheduledTaskFinished($queue, 0.01));
        $this->assertSame('running', $this->state('queue:work'));
        $queue->exitCode = 1;
        event(new ScheduledBackgroundTaskFinished($queue));
        $this->assertSame('failed', $this->state('queue:work'));

        // 10:00 tomorrow passed without a run; a skipped run is not a late one.
        $this->travelTo('2026-12-30 05:04:00');
        $this->assertSame('ok', $this->state('rates:ask-admin'));
        $this->travelTo('2026-12-30 05:10:00');
        $this->assertSame('late', $this->state('rates:ask-admin'));
        $this->assertFalse(app(TaskMonitor::class)->cronAlive());
        event(new ScheduledTaskSkipped($ask));
        $this->assertSame('ok', $this->state('rates:ask-admin'));
    }

    public function test_page_is_for_the_admin_and_every_task_has_a_title(): void
    {
        foreach ([$this->makeOwnerWithCompany(), $this->makeProducer()] as $user) {
            $this->actingAs($user)->get(route('admin.tasks.index'))->assertForbidden();
        }
        $this->actingAs($this->makeAdmin())->get(route('admin.tasks.index'))->assertOk()
            ->assertSee('Cron ishlamayapti')->assertSee('backup:run')->assertSee('Zaxira nusxasini olish');
        $this->get(route('admin.dashboard'))->assertSee('Fon vazifalarida muammo');

        foreach (app(TaskMonitor::class)->tasks() as $task) {
            $this->assertNotSame($task['name'], $task['title'], "TaskMonitor::TITLES has no {$task['name']}");
        }
    }

    public function test_unsent_messages_are_retried_or_deleted(): void
    {
        config(['queue.default' => 'database', 'services.telegram.bot_token' => '123:SECRET-x']);
        Http::fake(['*' => Http::response(['ok' => false], 500)]);
        $ids = collect([1, 2])->map(function () {
            DB::table('failed_jobs')->insert(['uuid' => $uuid = (string) Str::uuid(), 'connection' => 'database', 'queue' => 'default',
                'payload' => json_encode(['uuid' => $uuid, 'displayName' => 'App\\Notifications\\NewLead', 'attempts' => 3]),
                'exception' => "Exception: no route to https://api.telegram.org/bot123:SECRET-x/sendMessage\n#0 /var/www/secret.php", 'failed_at' => now()]);

            return $uuid;
        });

        $this->actingAs($this->makeOwnerWithCompany())->post(route('admin.tasks.retry', $ids[0]))->assertForbidden();
        $this->actingAs($this->makeAdmin())->get(route('admin.tasks.index'))->assertOk()
            ->assertSee('NewLead')->assertSee('no route to')->assertDontSee('SECRET')->assertDontSee('secret.php');

        $this->post(route('admin.tasks.retry', $ids[0]))->assertRedirect();
        $this->assertSame(1, DB::table('jobs')->count());
        $this->delete(route('admin.tasks.forget', $ids[1]))->assertRedirect();
        $this->assertSame(0, DB::table('failed_jobs')->count());
        $this->assertSame(1, app(TaskMonitor::class)->queue()['count']);
        $this->post(route('admin.tasks.retry', $ids[0]))->assertNotFound();
    }

    public function test_telegram_problems_are_shown(): void
    {
        config(['services.telegram.bot_token' => '123:SECRET-x']);
        Http::fake([
            '*/getWebhookInfo' => Http::response(['ok' => true, 'result' => ['url' => route('telegram.webhook'), 'last_error_date' => now()->timestamp, 'last_error_message' => 'Wrong response: 500']]),
            '*/sendMessage' => Http::sequence()->push(['ok' => false, 'description' => 'Forbidden: bot was blocked'], 403)->push(['ok' => true]),
            '*' => Http::response(['ok' => true, 'result' => ['username' => 'xbot']]),
        ]);
        $bot = app(TelegramBotService::class);
        $bot->sendMessage(1, 'a');
        $this->actingAs($this->makeAdmin())->get(route('admin.tasks.index'))
            ->assertSee('Forbidden: bot was blocked')->assertSee('Wrong response: 500')->assertDontSee('SECRET');

        $this->travel(5)->seconds();
        $bot->sendMessage(1, 'b');
        $this->get(route('admin.tasks.index'))->assertDontSee('Forbidden: bot was blocked');
    }
}
