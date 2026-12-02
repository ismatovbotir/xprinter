<?php

namespace Tests\Feature;

use App\Notifications\CompanyStatusChanged;
use App\Notifications\ServiceCenterRequested;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

/** "service" type is granted by admin only; producer never sees dealer names. */
class ServiceCenterRequestTest extends TestCase
{
    use RefreshDatabase, MakesCompanies;

    public function test_dealer_ticking_service_creates_request_instead_of_granting_it(): void
    {
        Notification::fake();
        $admin = $this->makeAdmin();
        $owner = $this->makeOwnerWithCompany(['types' => ['retail']]);

        $this->actingAs($owner)->put(route('marketplace.company.update'), ['types' => ['retail', 'service']])
            ->assertRedirect();

        $company = $owner->company->fresh();
        $this->assertSame(['retail'], $company->types);
        $this->assertFalse($company->isServiceCenter());
        $this->assertTrue($company->hasPendingServiceRequest());
        Notification::assertSentTo($admin, ServiceCenterRequested::class);

        // Saving again does not spam the admin.
        $this->actingAs($owner)->put(route('marketplace.company.update'), ['types' => ['retail', 'service']]);
        Notification::assertSentToTimes($admin, ServiceCenterRequested::class, 1);
    }

    public function test_admin_approves_or_rejects_service_request(): void
    {
        Notification::fake();
        $admin = $this->makeAdmin();
        $owner = $this->makeOwnerWithCompany(['types' => ['retail'], 'service_requested_at' => now()]);
        $company = $owner->company;

        $this->actingAs($admin)->patch(route('admin.companies.service-request', $company), ['decision' => 'approve'])
            ->assertRedirect();
        $this->assertTrue($company->fresh()->isServiceCenter());
        Notification::assertSentTo($owner, CompanyStatusChanged::class, fn ($n) => $n->event === 'service_approved');

        $other = $this->makeOwnerWithCompany(['types' => ['retail'], 'service_requested_at' => now()]);
        $this->actingAs($admin)->patch(route('admin.companies.service-request', $other->company), ['decision' => 'reject']);
        $this->assertFalse($other->company->fresh()->isServiceCenter());
        $this->assertNull($other->company->fresh()->service_requested_at);
    }

    public function test_owner_cannot_use_admin_service_endpoint(): void
    {
        $owner = $this->makeOwnerWithCompany(['types' => ['retail'], 'service_requested_at' => now()]);

        $this->actingAs($owner)->patch(route('admin.companies.service-request', $owner->company), ['decision' => 'approve'])
            ->assertForbidden();
        $this->assertFalse($owner->company->fresh()->isServiceCenter());
    }

    public function test_dealer_can_drop_service_type_themselves(): void
    {
        $owner = $this->makeOwnerWithCompany(['types' => ['retail', 'service']]);

        $this->actingAs($owner)->put(route('marketplace.company.update'), ['types' => ['retail']]);

        $this->assertFalse($owner->company->fresh()->isServiceCenter());
    }

    public function test_producer_partner_list_hides_dealer_names(): void
    {
        $owner = $this->makeOwnerWithCompany(['brand' => 'SecretBrandName']);

        $this->actingAs($this->makeProducer())->get(route('producer.partners.index'))
            ->assertOk()
            ->assertDontSee('SecretBrandName')
            ->assertSee($owner->company->anonymousCode());
    }
}
