<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class DevRoleSwitchTest extends TestCase
{
    use RefreshDatabase, MakesCompanies;

    private function asLocal(): void
    {
        $this->app['env'] = 'local';
        // CSRF is only auto-skipped in the "testing" env.
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
    }

    public function test_outside_local_guests_and_non_admins_get_404(): void
    {
        $this->makeAdmin();
        $owner = $this->makeOwnerWithCompany();

        $this->post('/_dev/switch-role', ['role' => 'admin'])->assertNotFound();
        $this->assertGuest();

        $this->actingAs($owner)->post('/_dev/switch-role', ['role' => 'admin'])->assertNotFound();
        $this->assertAuthenticatedAs($owner);
    }

    public function test_outside_local_switcher_is_hidden_from_non_admins(): void
    {
        $this->get('/')->assertOk()->assertDontSee('dev-rs', false);
        $this->actingAs($this->makeOwnerWithCompany())->get('/')->assertDontSee('dev-rs', false);
    }

    public function test_outside_local_admin_can_switch_and_come_back(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeOwnerWithCompany();

        $this->actingAs($admin)->get('/')->assertSee('dev-rs', false);

        $this->post('/_dev/switch-role', ['role' => 'owner', 'user_id' => $owner->id]);
        $this->assertAuthenticatedAs($owner);

        // Still an admin behind the wheel: the switcher stays and offers the way back.
        $this->get('/')->assertSee('dev-rs', false)->assertSee($admin->email);
        $this->post('/_dev/switch-role', ['role' => 'admin', 'user_id' => $admin->id]);
        $this->assertAuthenticatedAs($admin);
        $this->assertNull(session(\App\Http\Controllers\DevRoleSwitchController::IMPERSONATOR_KEY));

        $this->assertDatabaseHas('activity_log', ['log_name' => 'role_switch', 'causer_id' => $admin->id, 'subject_id' => $owner->id]);
    }

    public function test_outside_local_no_demo_users_are_created(): void
    {
        $this->actingAs($this->makeAdmin());

        $this->post('/_dev/switch-role', ['role' => 'client'])->assertNotFound();
        $this->assertDatabaseMissing('users', ['email' => 'client@dev.local']);
    }

    public function test_logs_in_as_first_user_of_role(): void
    {
        $this->asLocal();
        $admin = $this->makeAdmin();

        $this->post('/_dev/switch-role', ['role' => 'admin'])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);
        $this->get('/admin')->assertOk()->assertSee('dev-rs', false);
    }

    public function test_logs_in_as_chosen_user(): void
    {
        $this->asLocal();
        $this->makeAdmin();
        $second = $this->makeAdmin();

        $this->post('/_dev/switch-role', ['role' => 'admin', 'user_id' => $second->id]);
        $this->assertAuthenticatedAs($second);
    }

    public function test_creates_demo_user_when_role_has_none(): void
    {
        $this->asLocal();

        $this->post('/_dev/switch-role', ['role' => 'client'])->assertRedirect('/');
        $this->assertAuthenticatedAs(User::where('email', 'client@dev.local')->firstOrFail());
    }

    public function test_guest_logs_out(): void
    {
        $this->asLocal();
        $this->actingAs($this->makeAdmin());

        $this->post('/_dev/switch-role', ['role' => 'guest'])->assertRedirect('/');
        $this->assertGuest();
    }
}
