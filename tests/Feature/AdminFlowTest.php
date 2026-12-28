<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Lead;
use App\Models\User;
use App\Notifications\CompanyStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class AdminFlowTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        $this->actingAs($this->makeAdmin());
    }

    private function userForm(User $u, array $changes = []): array
    {
        return $changes + ['name' => $u->name, 'email' => $u->email, 'role' => $u->role, 'lang' => 'uz', 'phone' => $u->phone, 'company_id' => $u->company_id];
    }

    public function test_dashboard_lists_only_what_is_waiting(): void
    {
        \App\Models\MonitoredTask::create(['name' => 'queue:work', 'seen_at' => now(), 'started_at' => now()]);   // cron works
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('kutayotgan ish yo')->assertDontSee('NDS holatini tasdiqlash');

        $this->makeCompany(['status' => 'pending', 'vat_requested_at' => now()]);
        $asks = $this->makeCompany(['service_requested_at' => now(), 'brand' => 'Asks Service']);
        $this->makeCompany(['service_requested_at' => now(), 'types' => ['service'], 'brand' => 'Has Service']);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Yangi kompaniyani tekshirish')->assertSee('NDS holatini tasdiqlash');
        $this->get(route('admin.companies.index', ['waiting' => 'service']))->assertOk()->assertSee($asks->brand)->assertDontSee('Has Service');
    }

    public function test_status_filter_works_together_with_search(): void
    {
        $this->makeCompany(['brand' => 'Mega One']);
        $this->makeCompany(['brand' => 'Mega Two', 'status' => 'rejected']);

        $this->get(route('admin.companies.index', ['search' => 'Mega', 'status' => 'approved']))->assertSee('Mega One')->assertDontSee('Mega Two');
        $this->makeUser('producer', null, ['name' => 'Same Name', 'email' => 'factory-person@test.uz']);
        $this->makeUser('client', null, ['name' => 'Same Name', 'email' => 'buyer-person@test.uz']);
        $this->get(route('admin.users.index', ['search' => 'Same', 'role' => 'client']))
            // The dev role switcher prints emails too, so look at the list itself.
            ->assertViewHas('users', fn ($users) => $users->pluck('email')->all() === ['buyer-person@test.uz']);
    }

    public function test_company_edit_needs_a_reason_to_reject_and_a_unique_inn(): void
    {
        $other = $this->makeCompany();
        $company = $this->makeOwnerWithCompany()->company;
        $form = ['name' => 'A', 'inn' => $company->inn, 'status' => 'rejected', 'vat_status' => 'non_payer', 'manufacturer_status' => 'none'];
        $save = fn (array $change) => $this->put(route('admin.companies.update', $company), $change + $form);

        $save([])->assertSessionHasErrors('admin_note');
        $save(['admin_note' => 'Wrong phone', 'inn' => $other->inn])->assertSessionHasErrors('inn');
        $save(['admin_note' => 'Wrong phone'])->assertSessionHasNoErrors();
        $this->assertSame('Wrong phone', $company->fresh()->admin_note);
        $save(['status' => 'approved'])->assertSessionHasNoErrors();
        $this->assertNull($company->fresh()->admin_note);

        // A second approval sends nothing.
        $count = Notification::sent($company->users->first(), CompanyStatusChanged::class)->count();
        $this->patch(route('admin.companies.approve', $company));
        $this->assertCount($count, Notification::sent($company->users->first(), CompanyStatusChanged::class));
    }

    public function test_only_an_application_can_be_deleted_and_its_owner_may_apply_again(): void
    {
        $active = $this->makeOwnerWithCompany()->company;
        $this->delete(route('admin.companies.destroy', $active))->assertSessionHas('error');
        $this->assertModelExists($active);

        $owner = $this->makeOwnerWithCompany(['status' => 'rejected']);
        $this->delete(route('admin.companies.destroy', $owner->company))->assertSessionHas('success');
        $this->assertNull($owner->fresh()->company_id);
        $this->assertSame(1, Company::count());
    }

    public function test_editing_a_user_keeps_the_company_and_protects_the_last_owner(): void
    {
        $owner = $this->makeOwnerWithCompany(['status' => 'pending', 'brand' => 'Pending Brand']);
        $this->get(route('admin.users.edit', $owner))->assertOk()->assertSee('Pending Brand');

        $this->put(route('admin.users.update', $owner), $this->userForm($owner, ['role' => 'client']))->assertSessionHasErrors('role');
        $this->delete(route('admin.users.destroy', $owner))->assertSessionHas('error');
        $this->put(route('admin.users.update', $owner), $this->userForm($owner, ['phone' => '+998901234567', 'password' => 'new-password-1']))->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('new-password-1', $owner->fresh()->password));

        $admin = auth()->user();
        $this->put(route('admin.users.update', $admin), $this->userForm($admin, ['role' => 'client']))->assertSessionHasErrors('role');
        $this->put(route('admin.users.update', $owner), $this->userForm($owner, ['role' => 'user', 'company_id' => null]))->assertSessionHasErrors('company_id');
    }

    public function test_deleted_operators_leads_go_to_the_owner(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $operator = $this->makeUser('user', $owner->company);
        $lead = Lead::create(['name' => 'X', 'phone' => '+998901112233', 'company_id' => $owner->company_id, 'assigned_user_id' => $operator->id]);

        $this->delete(route('admin.users.destroy', $operator))->assertSessionHas('success');
        $this->assertSame($owner->id, $lead->fresh()->assigned_user_id);
    }
}
