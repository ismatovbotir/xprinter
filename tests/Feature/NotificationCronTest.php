<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Notifications\NewLead;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

/** Notifications wait in the queue until cron's queue:work run sends them. */
class NotificationCronTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    public function test_telegram_notification_is_sent_by_the_cron_run(): void
    {
        config(['queue.default' => 'database', 'services.telegram.bot_token' => 'test-token']);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);
        $owner = $this->makeUser('owner', $this->makeCompany(), ['telegram_chat_id' => '77']);
        $lead = Lead::create(['company_id' => $owner->company_id, 'type' => 'dealer', 'source' => 'partner_page', 'name' => 'Ali', 'phone' => '+998900000000', 'status' => 'new']);

        $owner->notify(new NewLead($lead));
        Http::assertNothingSent();

        $this->artisan('queue:work', ['--stop-when-empty' => true, '--max-time' => 50, '--tries' => 3]);
        Http::assertSentCount(1);
        $this->assertSame(0, DB::table('jobs')->count());
        $this->artisan('schedule:list')->expectsOutputToContain('queue:work --stop-when-empty');
    }
}
