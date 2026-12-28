<?php

namespace Tests\Feature;

use App\Jobs\SendTelegramMessage;
use App\Models\SiteSetting;
use App\Notifications\Channels\TelegramChannel;
use App\Notifications\CompanyRateExpired;
use App\Notifications\NewRegistration;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class NotificationSwitchTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $new = SiteSetting::create([])->fresh();   // what a new site starts with
        SiteSetting::current()->update($new->only('notify_telegram', 'notify_mail'));
        $new->delete();
        SiteSetting::forgetCache();
        config(['services.telegram.bot_token' => '123:x']);
        Http::fake(['*' => Http::response(['ok' => true, 'result' => []])]);
    }

    public function test_both_are_off_until_the_admin_switches_them_on(): void
    {
        $sent = [];
        Event::listen(NotificationSent::class, function ($e) use (&$sent) { $sent[] = $e->channel; });
        $admin = $this->makeAdmin();
        $admin->update(['telegram_chat_id' => '77']);
        $message = new NewRegistration($this->makeUser('owner', null));

        $admin->notify($message);
        SendTelegramMessage::dispatchSync('55', 'x');
        $this->assertSame([], $sent);
        Http::assertNothingSent();
        $admin->notify(new ResetPassword('token'));
        $this->assertSame(['mail'], $sent);

        $this->actingAs($admin)->get(route('admin.settings.edit'))->assertOk()->assertSee('Xabarnomalar')->assertSee('MAIL_MAILER=array');
        $this->get(route('admin.tasks.index'))->assertSee('Telegram va Email xabarnomalari');
        $this->patch(route('admin.settings.notifications', 'telegram'), ['on' => 1])->assertRedirect();
        $sent = [];
        $admin->notify($message);
        $this->assertSame([TelegramChannel::class], $sent);

        $this->patch(route('admin.settings.notifications', 'mail'), ['on' => 1])->assertRedirect();
        $this->patch(route('admin.settings.notifications', 'telegram'))->assertRedirect();
        $sent = [];
        $admin->notify($message);
        // Telegram is linked but switched off, so the single message goes by email.
        $admin->notify(new CompanyRateExpired(12000));
        $this->assertSame(['mail', 'mail'], $sent);
    }

    public function test_a_message_queued_before_the_switch_is_not_sent(): void
    {
        SiteSetting::current()->update(['notify_mail' => true]);
        SiteSetting::forgetCache();
        config(['queue.default' => 'database']);
        $sent = 0;
        Event::listen(NotificationSent::class, function () use (&$sent) { $sent++; });
        $this->makeAdmin()->notify(new NewRegistration($this->makeUser('owner', null)));
        SiteSetting::current()->update(['notify_mail' => false]);
        SiteSetting::forgetCache();

        $this->artisan('queue:work', ['--stop-when-empty' => true]);
        $this->assertSame(0, $sent);
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseCount('failed_jobs', 0);
    }

    public function test_only_the_admin_can_switch(): void
    {
        $this->actingAs($this->makeOwnerWithCompany())->patch(route('admin.settings.notifications', 'mail'), ['on' => 1])->assertForbidden();
        $this->actingAs($this->makeAdmin())->patch('/admin/settings/notifications/sms', ['on' => 1])->assertNotFound();
        $this->assertFalse(SiteSetting::notifies('mail'));
    }
}
