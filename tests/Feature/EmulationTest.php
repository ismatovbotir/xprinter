<?php

namespace Tests\Feature;

use App\Http\Controllers\DevRoleSwitchController;
use App\Livewire\LeadForm;
use App\Models\Lead;
use App\Models\PartnerTerm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

/** An admin who switched to another user only looks: nothing is saved for that user. */
class EmulationTest extends TestCase
{
    use RefreshDatabase, MakesCompanies;

    private User $admin;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = $this->makeAdmin();
        $this->owner = $this->makeOwnerWithCompany();
        $this->owner->forceFill(['remember_token' => 'keep-me'])->save();
    }

    private function emulate(User $user): void
    {
        $this->actingAs($this->admin)->post('/_dev/switch-role', ['role' => $user->role, 'user_id' => $user->id])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    /** The real browser payload, taken from the rendered page. */
    private function livewire(string $snapshot, array $calls, array $updates = [])
    {
        return $this->withHeaders(['X-Livewire' => '1'])->postJson(Livewire::getUpdateUri(), [
            'components' => [['snapshot' => $snapshot, 'updates' => (object) $updates, 'calls' => $calls]],
        ]);
    }

    public function test_forms_are_refused_and_nothing_changes(): void
    {
        $this->emulate($this->owner);
        $before = DB::table('users')->find($this->owner->id);

        $this->get('/profile')->assertOk()->assertSee('emulation-bar', false);
        $this->from('/profile')->put('/profile', ['name' => 'Hacked', 'lang' => 'ru', 'phone' => '+998901234567'])
            ->assertRedirect('/profile')->assertSessionHas('emulation_blocked');
        $this->post('/marketplace/team', ['name' => 'X', 'email' => 'x@example.com'])->assertSessionHas('emulation_blocked');
        $this->postJson('/onboarding/state', ['action' => 'visit', 'panel' => 'marketplace'])->assertForbidden();

        $this->assertEquals($before, DB::table('users')->find($this->owner->id));
        $this->assertDatabaseMissing('users', ['email' => 'x@example.com']);
    }

    public function test_language_can_be_changed_for_reading_only(): void
    {
        $this->emulate($this->owner);

        $this->get('/lang/en');
        $this->get('/marketplace')->assertOk()->assertSee('Nothing is saved');
        $this->assertSame('uz', $this->owner->fresh()->lang);
    }

    public function test_livewire_forms_cannot_send_but_the_screen_still_works(): void
    {
        $client = $this->makeUser('client');
        $this->emulate($client);
        $snapshot = json_encode(Livewire::test(LeadForm::class)->snapshot);

        $this->livewire($snapshot, [['method' => 'submit', 'params' => [], 'path' => '']])
            ->assertForbidden()->assertHeader('X-Emulation');
        $this->assertSame(0, Lead::count());

        $this->livewire($snapshot, [['method' => 'pick', 'params' => ['region'], 'path' => '']])->assertOk();
    }

    public function test_admin_sees_the_cabinet_even_when_the_owner_has_not_accepted_new_terms(): void
    {
        $term = PartnerTerm::create(['version' => '9.0', 'status' => 'draft']);
        $term->publish();
        $this->actingAs($this->owner)->get('/marketplace')->assertRedirect('/marketplace/terms');

        $this->emulate($this->owner);
        $this->get('/marketplace')->assertOk();
        $this->assertSame(0, $this->owner->company->agreements()->count());
    }

    public function test_logout_returns_to_the_admin_whose_changes_are_real(): void
    {
        $this->emulate($this->owner);

        $this->post('/logout')->assertRedirect('/admin');
        $this->assertAuthenticatedAs($this->admin);
        $this->assertNull(session(DevRoleSwitchController::IMPERSONATOR_KEY));
        $this->assertSame('keep-me', $this->owner->fresh()->getRememberToken());

        $this->get('/admin')->assertOk()->assertDontSee('emulation-bar', false);
        $this->get('/lang/ru');
        $this->assertSame('ru', $this->admin->fresh()->lang);
    }

    public function test_logging_out_from_the_switcher_does_not_touch_the_user(): void
    {
        $this->emulate($this->owner);

        $this->post('/_dev/switch-role', ['role' => 'guest'])->assertRedirect('/');
        $this->assertGuest();
        $this->assertSame('keep-me', $this->owner->fresh()->getRememberToken());
    }

    public function test_session_stays_read_only_when_the_admin_account_is_gone(): void
    {
        $this->emulate($this->owner);
        DB::table('users')->where('id', $this->admin->id)->update(['role' => 'client']);

        $this->put('/profile', ['name' => 'Hacked'])->assertSessionHas('emulation_blocked');
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_producer_can_be_emulated_and_the_owner_is_unaffected_by_the_rule(): void
    {
        $this->emulate($this->makeProducer());
        $this->get('/producer')->assertOk()->assertSee('emulation-bar', false);
        $this->post('/producer/serials/import')->assertSessionHas('emulation_blocked');

        $this->flushSession();
        $this->actingAs($this->owner)->get('/lang/ru');
        $this->assertSame('ru', $this->owner->fresh()->lang);
    }
}
