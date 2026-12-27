<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class OperatorFlowTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    private function form(array $attrs = []): array
    {
        return $attrs + ['name' => 'Aziz', 'last_name' => 'Karimov', 'phone' => '90 123 45 67', 'email' => 'aziz@example.uz',
            'lang' => 'uz', 'permissions' => ['view_leads']];
    }

    public function test_owner_adds_and_edits_an_operator(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $this->actingAs($owner)->post(route('marketplace.team.store'), $this->form(['password' => 'secret123', 'password_confirmation' => 'secret123']))
            ->assertRedirect(route('marketplace.team.index'));

        $operator = User::where('email', 'aziz@example.uz')->sole();
        $this->assertSame(['user', $owner->company_id, '+998901234567', ['view_leads']],
            [$operator->role, $operator->company_id, $operator->phone, $operator->permissions]);
        $this->assertTrue(Hash::check('secret123', $operator->password));

        // Empty password keeps the old one.
        $this->get(route('marketplace.team.edit', $operator))->assertOk()->assertSee('Karimov');
        $this->put(route('marketplace.team.update', $operator), $this->form(['permissions' => ['manage_prices'], 'role' => 'admin']))->assertSessionHasNoErrors();
        $operator->refresh();
        $this->assertSame(['user', ['manage_prices']], [$operator->role, $operator->permissions]);
        $this->assertTrue(Hash::check('secret123', $operator->password));

        $this->put(route('marketplace.team.update', $operator), $this->form(['password' => 'newpass456', 'password_confirmation' => 'newpass456']));
        $this->assertTrue(Hash::check('newpass456', $operator->fresh()->password));
        $this->get(route('marketplace.team.index'))->assertOk()->assertSee('Aziz Karimov');
    }

    public function test_repair_permission_is_only_for_service_centers_and_hidden_ones_are_kept(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $operator = $this->makeUser('user', $owner->company, ['permissions' => ['manage_serials', 'view_leads']]);
        $url = route('marketplace.team.update', $operator);

        $this->actingAs($owner)->put($url, $this->form(['permissions' => ['manage_service']]))->assertSessionHasErrors('permissions.0');
        $this->put($url, $this->form(['permissions' => ['manage_prices']]))->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing(['manage_prices', 'manage_serials'], $operator->fresh()->permissions);

        $owner->company->update(['types' => ['service']]);
        $this->actingAs($owner->fresh())->put($url, $this->form(['permissions' => ['manage_service']]))->assertSessionHasNoErrors();
    }

    public function test_other_companies_and_owners_cannot_be_edited(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $foreign = $this->makeUser('user', $this->makeCompany());

        $this->actingAs($owner)->get(route('marketplace.team.edit', $foreign))->assertForbidden();
        $this->put(route('marketplace.team.update', $foreign), $this->form())->assertForbidden();
        $this->put(route('marketplace.team.update', $owner), $this->form())->assertForbidden();
        $this->actingAs($this->makeUser('user', $owner->company))->get(route('marketplace.team.index'))->assertForbidden();
    }

    public function test_deleted_operators_requests_go_to_the_owner(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $operator = $this->makeUser('user', $owner->company);
        $lead = Lead::create(['company_id' => $owner->company_id, 'assigned_user_id' => $operator->id, 'name' => 'X', 'phone' => '+998901112233']);

        $this->actingAs($owner)->delete(route('marketplace.team.destroy', $operator))->assertRedirect();
        $this->assertSame($owner->id, $lead->fresh()->assigned_user_id);
    }

    public function test_operator_sees_only_what_was_granted(): void
    {
        $operator = $this->makeUser('user', $this->makeCompany(), ['permissions' => ['view_leads']]);

        $this->actingAs($operator)->get(route('marketplace.dashboard'))->assertOk()
            ->assertSee(route('marketplace.leads.index'))
            ->assertDontSee('nav-item-locked"', false)
            ->assertDontSee(route('marketplace.assortiment.index'));
    }

    public function test_everyone_can_change_their_own_password(): void
    {
        foreach ([$this->makeAdmin(), $this->makeUser('user', $this->makeCompany())] as $user) {
            $user->update(['password' => 'oldpass123']);
            $this->actingAs($user)->get(route('profile.edit'))->assertOk()->assertSee(route('profile.password'));

            $new = ['password' => 'newpass456', 'password_confirmation' => 'newpass456'];
            $this->put(route('profile.password'), $new + ['current_password' => 'wrong'])->assertSessionHasErrorsIn('changePassword', 'current_password');
            $this->put(route('profile.password'), $new + ['current_password' => 'oldpass123'])->assertSessionHas('success');
            $this->assertTrue(Hash::check('newpass456', $user->fresh()->password));
        }
    }
}
