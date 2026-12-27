<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Notifications\CompanyApplied;
use App\Notifications\CompanyStatusChanged;
use App\Notifications\VatCheckRequested;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

/** The owner is never stuck: rejected applications can be sent again, VAT checks can be asked for. */
class OwnerFlowTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    public function test_rejected_owner_corrects_and_resends_the_same_company(): void
    {
        Notification::fake();
        $admin = $this->makeAdmin();
        $owner = $this->makeOwnerWithCompany(['status' => 'rejected', 'admin_note' => 'INN xato', 'vat_status' => 'payer',
            'manufacturer_status' => 'authorized_partner']);
        $company = $owner->company;
        $city = $this->makeCity();
        $company->addresses()->create(['name' => 'Asosiy manzil', 'city_id' => $city->id]);

        $this->actingAs($owner)->get(route('marketplace.pending'))->assertOk()->assertSee(route('marketplace.onboarding'));
        $this->get(route('marketplace.onboarding'))->assertOk()->assertSee('INN xato')->assertSee($company->inn);

        $data = ['name' => 'Yangi nom', 'brand' => 'Yangi', 'phone' => '+998901234567', 'types' => ['retail'], 'city_id' => $city->id];
        $this->post(route('marketplace.onboarding.store'), $data + ['inn' => $this->makeCompany()->inn])->assertSessionHasErrors('inn');
        $this->post(route('marketplace.onboarding.store'), $data + ['inn' => '309999999'])->assertRedirect(route('marketplace.pending'));

        $fresh = $company->fresh();
        $this->assertSame(['pending', '309999999', null, 'non_payer', 'none', $company->slug],
            [$fresh->status, $fresh->inn, $fresh->admin_note, $fresh->vat_status, $fresh->manufacturer_status, $fresh->slug]);
        $this->assertSame(1, $fresh->addresses()->count());
        $this->assertSame(2, Company::count());
        Notification::assertSentTo($admin, CompanyApplied::class, fn ($n) => $n->again);

        // Waiting again: the form is closed.
        $this->actingAs($owner->fresh())->get(route('marketplace.onboarding'))->assertRedirect(route('marketplace.pending'));
    }

    public function test_approved_owner_leaves_the_waiting_page(): void
    {
        $this->actingAs($this->makeOwnerWithCompany())->get(route('marketplace.pending'))->assertRedirect(route('marketplace.dashboard'));
        $this->actingAs($this->makeUser('owner'))->get(route('marketplace.pending'))->assertRedirect(route('marketplace.onboarding'));
    }

    public function test_vat_check_is_requested_once_and_decided_by_admin(): void
    {
        Notification::fake();
        $admin = $this->makeAdmin();
        $owner = $this->makeOwnerWithCompany();
        $company = $owner->company;

        $this->actingAs($owner)->get(route('marketplace.dashboard'))->assertOk()
            ->assertSee(route('marketplace.company.vat-request'))->assertDontSee('href="#"', false);
        $this->post(route('marketplace.company.vat-request'))->assertSessionHas('success');
        $this->post(route('marketplace.company.vat-request'));
        Notification::assertSentToTimes($admin, VatCheckRequested::class, 1);
        $this->assertSame('non_payer', $company->fresh()->vat_status);
        $this->patch(route('admin.companies.vat-request', $company), ['decision' => 'approve'])->assertForbidden();

        $this->actingAs($admin)->get(route('admin.companies.show', $company))->assertOk()->assertSee(route('admin.companies.vat-request', $company));
        $this->get(route('admin.companies.index'))->assertOk()->assertSee('NDS?');
        $this->patch(route('admin.companies.vat-request', $company), ['decision' => 'reject'])->assertRedirect();
        $this->assertFalse($company->fresh()->hasPendingVatRequest());
        Notification::assertSentTo($owner, CompanyStatusChanged::class, fn ($n) => $n->event === 'vat_rejected');

        $this->actingAs($owner->fresh())->post(route('marketplace.company.vat-request'));
        $this->actingAs($admin)->patch(route('admin.companies.vat-request', $company), ['decision' => 'approve']);
        $this->assertSame('payer', $company->fresh()->vat_status);
        Notification::assertSentTo($owner, CompanyStatusChanged::class, fn ($n) => $n->event === 'vat');
    }

    public function test_operator_sees_no_owner_actions(): void
    {
        $operator = $this->makeUser('user', $this->makeCompany(), ['permissions' => []]);

        $this->actingAs($operator)->get(route('marketplace.dashboard'))->assertOk()
            ->assertDontSee(route('marketplace.company.vat-request'))
            ->assertDontSee(route('marketplace.assortiment.create'))
            ->assertDontSee(route('marketplace.company.show'));
        $this->post(route('marketplace.company.vat-request'))->assertForbidden();
    }
}
