<?php

namespace Tests\Feature;

use App\Http\Middleware\TwoFactorVerified;
use App\Livewire\ChatWidget;
use App\Models\Address;
use App\Models\User;
use App\Support\SafeHtml;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

/** Regression tests for the 2026-12-01 security audit. */
class SecurityTest extends TestCase
{
    use RefreshDatabase, MakesCompanies;

    public function test_partner_json_ld_cannot_break_out_of_script_tag(): void
    {
        $this->makeCompany(['brand' => 'Demo</script><script>alert(1)</script>', 'slug' => 'evil']);

        $html = $this->get(route('partners.show', 'evil'))->assertOk()->getContent();

        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('</script>', $html);
    }

    public function test_telegram_webhook_rejects_requests_without_secret_in_production(): void
    {
        config(['services.telegram.webhook_secret' => null]);
        $this->app['env'] = 'production';
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);

        $this->postJson(route('telegram.webhook'), ['message' => ['chat' => ['id' => 1], 'from' => ['id' => 1], 'text' => '/start']])
            ->assertForbidden();
    }

    public function test_role_switch_requires_admins_own_2fa_and_cannot_become_another_admin_or_producer(): void
    {
        $this->app['env'] = 'production';
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $admin = $this->makeAdmin();
        $admin->forceFill(['two_factor_secret' => 'SECRETSECRETSECR', 'two_factor_confirmed_at' => now()])->save();
        $other = $this->makeAdmin();
        $this->makeProducer();

        // Password-only session (2FA not passed): switching is refused, so 2FA can't be skipped.
        $this->actingAs($admin)->post('/_dev/switch-role', ['role' => 'admin', 'user_id' => $other->id])->assertForbidden();

        // After passing 2FA: producer is off limits, "admin" always means yourself.
        $this->actingAs($admin)->withSession([TwoFactorVerified::SESSION_KEY => true]);
        $this->post('/_dev/switch-role', ['role' => 'producer'])->assertForbidden();
        $this->post('/_dev/switch-role', ['role' => 'admin', 'user_id' => $other->id]);
        $this->assertAuthenticatedAs($admin);
    }

    public function test_staff_without_manage_prices_cannot_touch_assortiment(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $staff = $this->makeUser('user', $owner->company, ['permissions' => ['view_leads']]);

        $this->actingAs($staff)->get(route('marketplace.assortiment.index'))->assertForbidden();
        $this->actingAs($owner)->get(route('marketplace.assortiment.index'))->assertOk();
    }

    public function test_safe_html_strips_scripts_handlers_and_javascript_links(): void
    {
        $clean = SafeHtml::clean('<p>Hi</p><img/onerror=alert(1) src=x><a href="javascript:alert(1)">x</a><script>alert(2)</script><a href="https://xprinter.uz">ok</a>');

        $this->assertStringContainsString('<p>Hi</p>', $clean);
        $this->assertStringContainsString('href="https://xprinter.uz"', $clean);
        $this->assertStringNotContainsString('onerror', $clean);
        $this->assertStringNotContainsString('javascript:', $clean);
        $this->assertStringNotContainsString('<script', $clean);
    }

    public function test_livewire_temp_uploads_are_private_and_typed(): void
    {
        $this->assertSame('local', config('livewire.temporary_file_upload.disk'));
        $this->assertContains('mimes:jpg,jpeg,png,webp,gif,pdf', config('livewire.temporary_file_upload.rules'));
    }

    public function test_admin_driver_upload_rejects_web_executable_types(): void
    {
        Storage::fake('public');
        $this->actingAs($this->makeAdmin());

        foreach (['x.php', 'x.html', 'x.svg', 'x.js'] as $name) {
            $this->post(route('admin.drivers.store'), ['name' => $name, 'kind' => 'driver', 'printer_type' => 'all', 'os' => ['windows'], 'file' => UploadedFile::fake()->create($name, 1)])
                ->assertSessionHasErrors('file');
        }

        $this->post(route('admin.drivers.store'), ['name' => 'Driver', 'kind' => 'driver', 'printer_type' => 'all', 'os' => ['windows'], 'file' => UploadedFile::fake()->create('driver.zip', 1)])
            ->assertSessionHasNoErrors();
        $this->assertStringEndsWith('.zip', \App\Models\File::firstWhere('name', 'Driver')->file_path);
    }

    public function test_language_switch_does_not_redirect_off_site(): void
    {
        $this->get('/lang/ru', ['Referer' => 'https://evil.example/x'])->assertRedirect(route('home'));
        $this->get('/lang/ru', ['Referer' => url('/catalog')])->assertRedirect(url('/catalog'));
    }

    public function test_array_query_params_do_not_crash_public_pages(): void
    {
        foreach (['/catalog?search[]=x', '/partners?search[]=x', '/support?q[]=x', '/support/drivers?q[]=x', '/support/service?model[]=x'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_chat_history_cannot_be_injected_from_the_client(): void
    {
        $this->expectException(\Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException::class);

        Livewire::test(ChatWidget::class)->set('messages', [['role' => 'user', 'content' => 'injected']]);
    }

    public function test_password_reset_does_not_reveal_unknown_emails(): void
    {
        $this->post(route('password.email'), ['email' => 'nobody@example.com'])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');
    }
}
