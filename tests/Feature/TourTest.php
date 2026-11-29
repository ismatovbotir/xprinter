<?php

namespace Tests\Feature;

use App\Support\Onboarding;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class TourTest extends TestCase
{
    use RefreshDatabase, MakesCompanies;

    private function post_(string $action, string $panel, ?string $key = null)
    {
        return $this->postJson(route('onboarding.state'), array_filter(compact('action', 'panel', 'key')));
    }

    public function test_new_user_gets_the_tour_then_menu_hints(): void
    {
        $admin = $this->makeAdmin();

        $cfg = Onboarding::config($admin, 'admin');
        $this->assertTrue($cfg['tour']);
        $this->assertSame([], $cfg['hints']);
        $this->assertSame('admin.welcome', $cfg['steps'][0]['key']);
        $this->assertNull($cfg['steps'][0]['href']);

        $this->actingAs($admin)->post_('tour_done', 'admin')->assertOk();
        $cfg = Onboarding::config($admin->fresh(), 'admin');
        $this->assertFalse($cfg['tour']);
        $this->assertCount(count($cfg['steps']) - 1, $cfg['hints']);   // every menu step, not the welcome card
    }

    public function test_hints_disappear_once_opened_and_after_three_visits(): void
    {
        $admin = $this->makeAdmin();
        $this->actingAs($admin)->post_('tour_done', 'admin');

        $this->post_('hint_seen', 'admin', 'admin.leads')->assertOk();
        $this->post_('hint_seen', 'admin', 'marketplace.team');   // other panel's key is ignored
        $keys = collect(Onboarding::config($admin->fresh(), 'admin')['hints'])->pluck('key');
        $this->assertNotContains('admin.leads', $keys);
        $this->assertSame(['admin.leads'], $admin->fresh()->ui_state['hints']);

        foreach (range(1, 4) as $i) {
            $this->post_('visit', 'admin');
        }
        $this->assertSame([], Onboarding::config($admin->fresh(), 'admin')['hints']);
    }

    public function test_restart_replays_the_tour_for_the_users_panel(): void
    {
        $owner = $this->makeOwnerWithCompany(['status' => 'approved']);
        $this->actingAs($owner)->post_('tour_done', 'marketplace');
        $this->post_('hint_seen', 'marketplace', 'marketplace.leads');

        $this->post(route('onboarding.restart'))->assertRedirect();

        $cfg = Onboarding::config($owner->fresh(), 'marketplace');
        $this->assertTrue($cfg['tour']);
        $this->assertSame([], $owner->fresh()->ui_state['hints']);
    }

    public function test_panels_render_the_tour_but_not_before_company_approval(): void
    {
        $this->actingAs($this->makeAdmin())->get(route('admin.dashboard'))->assertOk()->assertSee('ob-config', false);
        $this->actingAs($this->makeProducer())->get(route('producer.dashboard'))->assertOk()->assertSee('ob-config', false);
        $this->actingAs($this->makeOwnerWithCompany(['status' => 'approved']))->get(route('marketplace.dashboard'))->assertSee('ob-config', false);
        $this->actingAs($this->makeOwnerWithCompany(['status' => 'pending']))->get(route('marketplace.pending'))->assertDontSee('ob-config', false);
    }

    public function test_state_endpoint_validates_input_and_needs_login(): void
    {
        $this->post_('visit', 'admin')->assertUnauthorized();
        $this->actingAs($this->makeAdmin())->post_('reset', 'admin')->assertUnprocessable();
        $this->post_('visit', 'nope')->assertUnprocessable();
    }
}
