<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\SiteSetting;
use App\Models\SubscriptionPayment;
use App\Notifications\SubscriptionNotice;
use App\Services\Billing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class BillingTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    public function test_admin_issues_a_bill_and_a_payment_settles_it(): void
    {
        Notification::fake();
        $admin = $this->makeAdmin();
        $owner = $this->makeOwnerWithCompany(['trial_started_at' => now()->subDays(85)]);
        $company = $owner->company;

        $issue = fn ($months) => $this->actingAs($admin)->post(route('admin.billing.invoices.store'), ['company_id' => $company->id, 'months' => $months, 'amount' => $months * 500000])->assertSessionHasNoErrors();
        $issue(1);
        $issue(3);
        $this->assertSame(['cancelled', 'open'], Invoice::orderBy('id')->pluck('status')->all());
        $bill = Invoice::latest('id')->first();
        Notification::assertSentTo($owner, SubscriptionNotice::class, fn ($n) => $n->event === 'invoice'
            && str_contains($n->toTelegram($owner), $bill->number) && str_contains($n->toTelegram($owner), '1 500 000'));

        $pay = fn ($amount) => $this->post(route('admin.companies.subscription-payments.store', $company), ['months' => 3, 'amount' => $amount, 'paid_on' => today()->subDay()->toDateString(), 'method' => 'cash', 'from_billing' => 1])
            ->assertRedirect(route('admin.billing.index'));
        $pay(1000);
        $this->assertSame('open', $bill->fresh()->status);
        $pay(1500000);
        $this->assertSame('paid', $bill->fresh()->status);
        $this->assertSame('cash', $bill->fresh()->payment_id ? SubscriptionPayment::find($bill->fresh()->payment_id)->method : null);
        $this->post(route('admin.companies.subscription-payments.store', $company), ['months' => 1, 'amount' => 1, 'paid_on' => today()->addDay()->toDateString()])->assertSessionHasErrors('paid_on');
    }

    public function test_only_the_last_payment_can_be_cancelled_and_the_period_goes_back(): void
    {
        $admin = $this->makeAdmin();
        $company = $this->makeOwnerWithCompany(['trial_started_at' => now()->subDays(120)])->company;
        $first = Billing::pay($company, ['months' => 1, 'amount' => 500000], $admin);
        $bill = Billing::issue($company->fresh(), 1);
        $second = Billing::pay($company->fresh(), ['months' => 1, 'amount' => 500000], $admin);
        $this->actingAs($admin);

        $this->patch(route('admin.billing.payments.cancel', $first))->assertSessionHas('error');
        $this->patch(route('admin.billing.payments.cancel', $second))->assertSessionHas('success');
        $this->assertSame($first->period_to->toDateString(), $company->fresh()->paid_until->toDateString());
        $this->assertSame('open', $bill->fresh()->status);

        $this->patch(route('admin.billing.payments.cancel', $first))->assertSessionHas('success');
        $this->assertSame('expired', $company->fresh()->subscriptionStatus());
        $this->patch(route('admin.billing.payments.cancel', $first))->assertSessionHas('error');

        $csv = $this->get(route('admin.billing.export'))->assertOk()->streamedContent();
        $this->assertSame(2, substr_count($csv, 'bekor qilingan'));
    }

    public function test_billing_page_filters_companies_and_shows_every_tab(): void
    {
        $this->makeOwnerWithCompany(['brand' => 'Ending Dealer', 'trial_started_at' => now()->subDays(85)]);
        $late = $this->makeOwnerWithCompany(['brand' => 'Late Dealer', 'trial_started_at' => now()->subDays(120)])->company;
        $page = fn (array $q = []) => $this->actingAs($this->makeAdmin())->get(route('admin.billing.index', $q))->assertOk();

        $page()->assertSee('Ending Dealer')->assertSee('Late Dealer');
        $page(['status' => 'ending'])->assertSee('Ending Dealer')->assertDontSee('Late Dealer');
        $page(['status' => 'expired', 'q' => 'late'])->assertSee('Late Dealer')->assertDontSee('Ending Dealer');

        $bill = Billing::issue($late, 2);
        $page(['tab' => 'invoices'])->assertSee($bill->number)->assertSee('1 000 000');
        Billing::pay($late, ['months' => 2, 'amount' => 1000000]);
        $page(['tab' => 'payments'])->assertSee('Late Dealer');
        $page(['tab' => 'payments', 'month' => '2020-01'])->assertDontSee('Late Dealer');
        $this->actingAs($this->makeOwnerWithCompany())->get(route('admin.billing.index'))->assertForbidden();
    }

    public function test_price_and_bank_details_reach_new_bills_and_the_owner(): void
    {
        $owner = $this->makeOwnerWithCompany(['trial_started_at' => now()->subDays(85)]);
        $this->actingAs($this->makeAdmin())->put(route('admin.billing.settings'), ['subscription_price' => 600000, 'payment_details' => 'MFO 00444'])->assertSessionHasNoErrors();
        $this->assertSame(600000, SiteSetting::current()->subscriptionPrice());

        // Seven days before the end the reminder creates the bill, once.
        $this->artisan('subscription:remind');
        $this->travel(4)->days();
        $this->artisan('subscription:remind');
        $bill = Invoice::sole();
        $this->assertSame(600000, $bill->amount);

        $this->actingAs($owner)->get(route('marketplace.billing.index'))->assertOk()->assertSee('600 000')->assertSee('MFO 00444')->assertSee($bill->number);
        $this->get(route('marketplace.billing.invoices.show', $bill))->assertOk()->assertSee('MFO 00444')->assertSee($owner->company->name);
        $this->actingAs($this->makeOwnerWithCompany())->get(route('marketplace.billing.invoices.show', $bill))->assertNotFound();
        $this->actingAs($this->makeUser('user', $owner->company))->get(route('marketplace.billing.index'))->assertForbidden();
    }
}
