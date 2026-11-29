<?php

namespace Tests\Feature;

use App\Livewire\LeadForm;
use App\Models\Address;
use App\Models\City;
use App\Models\Company;
use App\Models\Lead;
use App\Notifications\CompanyStatusChanged;
use App\Notifications\NewLead;
use App\Notifications\RegionLeadAvailable;
use App\Services\Leads;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class LeadsTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    private function dealerIn(City $city, array $attrs = []): Company
    {
        $company = $this->makeCompany($attrs);
        Address::create(['company_id' => $company->id, 'city_id' => $city->id, 'name' => 'Shop']);
        $this->makeUser('owner', $company);

        return $company;
    }

    public function test_phone_normalization(): void
    {
        $this->assertSame('+998901234567', Leads::normalizePhone('+998 90 123-45-67'));
        $this->assertSame('+998901234567', Leads::normalizePhone('90 123 45 67'));
        $this->assertNull(Leads::normalizePhone('12345'));
        $this->assertNull(Leads::normalizePhone('+7 999 123 45 67'));
    }

    public function test_buyer_sends_request_to_one_dealer_and_dealer_is_notified(): void
    {
        $product = $this->makeProduct();
        $company = $this->makeCompany(['brand' => 'Print Pro']);
        $owner = $this->makeUser('owner', $company);
        $denied = $this->makeUser('user', $company, ['permissions' => ['manage_prices']]);

        Livewire::test(LeadForm::class, ['productId' => $product->id, 'dealers' => [$company->id => 'Print Pro']])
            ->dispatch('lead-dealer', id: $company->id)
            ->assertSet('target', $company->id)
            ->set('name', 'Aziz')
            ->set('phone', '90 123 45 67')
            ->set('message', '2 dona kerak')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('done', fn ($v) => $v !== null);

        $lead = Lead::sole();
        $this->assertSame($company->id, $lead->company_id);
        $this->assertSame('+998901234567', $lead->phone);
        $this->assertSame('dealer', $lead->type);

        Notification::assertSentTo($owner, NewLead::class);
        Notification::assertNotSentTo($denied, NewLead::class);
    }

    public function test_cannot_target_a_dealer_outside_the_list_or_unapproved(): void
    {
        $listed = $this->makeCompany();
        $pending = $this->makeCompany(['status' => 'pending']);

        Livewire::test(LeadForm::class, ['dealers' => [$listed->id => 'Listed']])
            ->set('target', $pending->id)->set('name', 'Aziz')->set('phone', '901234567')
            ->call('submit')
            ->assertHasErrors('target');

        $this->assertSame(0, Lead::count());
    }

    public function test_invalid_phone_and_honeypot(): void
    {
        $company = $this->makeCompany();

        Livewire::test(LeadForm::class, ['companyId' => $company->id, 'source' => 'partner_page'])
            ->set('name', 'Aziz')->set('phone', '123')
            ->call('submit')
            ->assertHasErrors('phone');

        Livewire::test(LeadForm::class, ['companyId' => $company->id, 'source' => 'partner_page'])
            ->set('name', 'Bot')->set('phone', '901234567')->set('website', 'http://spam')
            ->call('submit')
            ->assertSet('done', fn ($v) => $v !== null);

        $this->assertSame(0, Lead::count());
    }

    public function test_region_request_goes_to_every_dealer_in_region_and_first_accept_wins(): void
    {
        $city = $this->makeCity();
        $other = City::create(['region_id' => \App\Models\Region::create(['country_id' => $city->region->country_id])->id]);
        $a = $this->dealerIn($city, ['brand' => 'A']);
        $b = $this->dealerIn($city, ['brand' => 'B']);
        $far = $this->dealerIn($other, ['brand' => 'Far']);

        Livewire::test(LeadForm::class, ['source' => 'region_form'])
            ->assertSet('target', 'region')
            ->set('regionId', (string) $city->region_id)->set('name', 'Dilnoza')->set('phone', '+998935556677')
            ->call('submit')
            ->assertHasNoErrors();

        $lead = Lead::sole();
        $this->assertNull($lead->company_id);
        Notification::assertSentTo($a->users->first(), RegionLeadAvailable::class);
        Notification::assertSentTo($b->users->first(), RegionLeadAvailable::class);
        Notification::assertNotSentTo($far->users->first(), RegionLeadAvailable::class);

        $ownerA = $a->users->first();
        $ownerB = $b->users->first();

        // Before accepting, the phone is hidden.
        $this->actingAs($ownerA)->get(route('marketplace.leads.show', $lead))
            ->assertOk()->assertDontSee('+998935556677')->assertSee('Qabul qilish');

        $this->actingAs($ownerA)->post(route('marketplace.leads.accept', $lead))
            ->assertRedirect(route('marketplace.leads.show', $lead));
        $this->actingAs($ownerB)->post(route('marketplace.leads.accept', $lead))
            ->assertRedirect(route('marketplace.leads.index'))->assertSessionHas('error');

        $lead->refresh();
        $this->assertSame($a->id, $lead->company_id);
        $this->assertSame('in_progress', $lead->status);

        $this->actingAs($ownerA)->get(route('marketplace.leads.show', $lead))->assertSee('+998935556677');
        $this->actingAs($ownerB)->get(route('marketplace.leads.show', $lead))->assertNotFound();
        $this->actingAs($far->users->first())->post(route('marketplace.leads.accept', $lead))->assertSessionHas('error');
    }

    public function test_dealer_updates_status_and_assigns_team_member(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser('owner', $company);
        $manager = $this->makeUser('user', $company, ['permissions' => ['view_leads']]);
        $lead = Lead::create(['company_id' => $company->id, 'name' => 'X', 'phone' => '+998901112233']);

        $this->actingAs($owner)->patch(route('marketplace.leads.update', $lead), [
            'status' => 'won', 'assigned_user_id' => $manager->id,
        ])->assertRedirect();

        $lead->refresh();
        $this->assertSame('won', $lead->status);
        $this->assertSame($manager->id, $lead->assigned_user_id);
        $this->assertNotNull($lead->closed_at);

        $this->actingAs($manager)->get(route('marketplace.leads.index', ['mine' => 1]))->assertOk()->assertSee('+998901112233');
    }

    public function test_other_company_and_users_without_permission_cannot_see_leads(): void
    {
        $company = $this->makeCompany();
        $lead = Lead::create(['company_id' => $company->id, 'name' => 'X', 'phone' => '+998901112233']);

        $this->actingAs($this->makeOwnerWithCompany())->get(route('marketplace.leads.show', $lead))->assertNotFound();
        $this->actingAs($this->makeUser('user', $company, ['permissions' => ['manage_prices']]))
            ->get(route('marketplace.leads.index'))->assertForbidden();
    }

    public function test_public_pages_show_the_request_form(): void
    {
        $product = $this->makeProduct();
        $company = $this->makeCompany(['slug' => 'print-pro']);

        $this->get(route('products.show', [$product->category->slug, $product->slug]))->assertOk()->assertSeeLivewire(LeadForm::class);
        $this->get(route('partners.show', 'print-pro'))->assertOk()->assertSeeLivewire(LeadForm::class);
        $this->get(route('partners.index'))->assertOk()->assertSeeLivewire(LeadForm::class);
    }

    public function test_owner_is_notified_on_approve_reject_and_vat_change(): void
    {
        $admin = $this->makeAdmin();
        $company = $this->makeCompany(['status' => 'pending']);
        $owner = $this->makeUser('owner', $company);

        $this->actingAs($admin)->patch(route('admin.companies.approve', $company));
        Notification::assertSentTo($owner, CompanyStatusChanged::class, fn ($n) => $n->event === 'approved');

        $this->actingAs($admin)->patch(route('admin.companies.reject', $company), ['admin_note' => 'INN noto\'g\'ri']);
        Notification::assertSentTo($owner, CompanyStatusChanged::class, fn ($n) => $n->event === 'rejected');

        $company->refresh();
        $this->actingAs($admin)->put(route('admin.companies.update', $company), [
            'name' => $company->name, 'status' => 'rejected', 'vat_status' => 'payer', 'manufacturer_status' => 'none',
        ]);
        Notification::assertSentTo($owner, CompanyStatusChanged::class, fn ($n) => $n->event === 'vat');
    }

    public function test_telegram_clients_with_placeholder_email_get_no_mail(): void
    {
        $user = $this->makeUser('owner', null, ['email' => 'tg1@telegram.xprinter.uz', 'telegram_chat_id' => '555']);
        $lead = Lead::create(['name' => 'X', 'phone' => '+998901112233']);

        $this->assertSame([\App\Notifications\Channels\TelegramChannel::class], (new NewLead($lead))->via($user));
    }
}
