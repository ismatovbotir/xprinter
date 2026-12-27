<?php

namespace Tests\Feature;

use App\Models\CompanyProduct;
use App\Models\Price;
use App\Models\Product;
use App\Notifications\SubscriptionNotice;
use App\Services\Pricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class SubscriptionTest extends TestCase
{
    use RefreshDatabase, MakesCompanies;

    private function addProduct($owner, Product $product, array $extra = [])
    {
        return $this->actingAs($owner)->post(route('marketplace.assortiment.store'), $extra + [
            'product_id'      => $product->id,
            'price_retail'    => 1250000,
            'price_wholesale' => 1100000,
            'currency'        => 'uzs',
            'is_available'    => 1,
        ]);
    }

    private function offer(Product $product, array $companyAttrs): CompanyProduct
    {
        $owner = $this->makeOwnerWithCompany(['status' => 'approved'] + $companyAttrs);
        $cp = CompanyProduct::create(['company_id' => $owner->company_id, 'product_id' => $product->id, 'is_available' => true]);
        Price::create(['company_product_id' => $cp->id, 'type' => 'retail', 'value' => 1000000, 'currency' => 'uzs']);

        return $cp;
    }

    public function test_first_product_requires_accepting_terms_and_starts_the_trial(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $product = $this->makeProduct();

        $this->addProduct($owner, $product)->assertSessionHasErrors('subscription_accepted');
        $this->assertSame(0, CompanyProduct::count());
        $this->assertNull($owner->company->fresh()->trial_started_at);

        $this->addProduct($owner, $product, ['subscription_accepted' => 1])->assertRedirect(route('marketplace.assortiment.index'));

        $company = $owner->company->fresh();
        $this->assertNotNull($company->trial_started_at);
        $this->assertSame('trial', $company->subscriptionStatus());
        $this->assertSame(90, $company->daysLeft());
        $this->assertDatabaseHas('activity_log', ['log_name' => 'subscription', 'causer_id' => $owner->id]);

        // Later products don't ask again.
        $this->addProduct($owner, $this->makeProduct())->assertSessionHasNoErrors();
        $this->assertSame(2, CompanyProduct::count());
    }

    public function test_add_form_shows_the_terms_modal_only_before_the_first_product(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $this->makeProduct();

        $this->actingAs($owner)->get(route('marketplace.assortiment.create'))->assertOk()->assertSee('sub-modal', false);

        $owner->company->startTrial();
        $this->actingAs($owner)->get(route('marketplace.assortiment.create'))->assertDontSee('sub-modal', false);
    }

    public function test_expired_dealers_offers_are_hidden_from_the_public_site(): void
    {
        $product = $this->makeProduct();
        $this->offer($product, ['brand' => 'Trial Dealer', 'trial_started_at' => now()->subDays(10)]);
        $this->offer($product, ['brand' => 'Expired Dealer', 'trial_started_at' => now()->subDays(105)]);
        $this->offer($product, ['brand' => 'Paid Dealer', 'trial_started_at' => now()->subDays(120), 'paid_until' => now()->addDays(5)->toDateString()]);

        $brands = Pricing::offersFor($product)->pluck('company.brand')->all();
        $this->assertEqualsCanonicalizing(['Trial Dealer', 'Paid Dealer'], $brands);
        $this->assertSame(2, Pricing::summaries([$product->id])[$product->id]['dealers']);
    }

    public function test_admin_payment_extends_from_the_end_of_the_current_period(): void
    {
        $admin = $this->makeAdmin();
        $owner = $this->makeOwnerWithCompany(['status' => 'approved', 'trial_started_at' => now()->subDays(20)]);
        $company = $owner->company;
        $trialEnd = $company->trialEndsAt()->toDateString();

        $this->actingAs($admin)->post(route('admin.companies.subscription-payments.store', $company), [
            'months' => 2, 'amount' => 1000000, 'note' => 'PP-17',
        ])->assertRedirect();

        $company->refresh();
        $payment = $company->subscriptionPayments()->first();
        $this->assertSame(now()->parse($trialEnd)->addDay()->toDateString(), $payment->period_from->toDateString());
        $this->assertSame($payment->period_to->toDateString(), $company->paid_until->toDateString());
        $this->assertSame(1000000, $payment->amount);
        $this->assertSame($admin->id, $payment->recorded_by);

        // Expired company: payment restarts from today.
        $late = $this->makeOwnerWithCompany(['status' => 'approved', 'trial_started_at' => now()->subDays(120)])->company;
        $this->assertSame('expired', $late->subscriptionStatus());
        $late->recordPayment(1, 500000, $admin);
        $this->assertSame('active', $late->fresh()->subscriptionStatus());
        $this->assertSame(today()->toDateString(), $late->subscriptionPayments()->first()->period_from->toDateString());
    }

    public function test_dashboard_shows_status_and_admin_page_shows_subscription_card(): void
    {
        $owner = $this->makeOwnerWithCompany(['status' => 'approved', 'trial_started_at' => now()->subDays(100)]);

        $this->actingAs($owner)->get(route('marketplace.dashboard'))->assertOk()->assertSee('sub-status', false);
        $this->actingAs($this->makeAdmin())->get(route('admin.companies.show', $owner->company))
            ->assertOk()->assertSee("To'lovni qayd etish", false);
    }

    public function test_company_is_hidden_everywhere_after_the_period_ends_and_returns_after_payment(): void
    {
        $cp = $this->offer($this->makeProduct(), ['brand' => 'Late Dealer', 'phone' => '+998907778899', 'trial_started_at' => now()->subDays(120)]);
        $company = $cp->company;
        $page = route('partners.show', $company->slug);

        $this->get(route('partners.index'))->assertOk()->assertDontSee('Late Dealer');
        $this->get('/sitemap.xml')->assertOk()->assertDontSee($page);
        $this->get($page)->assertOk()->assertSee('Late Dealer')->assertSee('noindex', false)
            ->assertDontSee('907778899')->assertDontSeeLivewire(\App\Livewire\LeadForm::class);

        $company->recordPayment(1, 500000);
        \Illuminate\Support\Facades\Cache::flush();
        $this->get(route('partners.index'))->assertSee('Late Dealer');
        $this->get('/sitemap.xml')->assertSee($page);
        $this->get($page)->assertSee('907778899')->assertSeeLivewire(\App\Livewire\LeadForm::class);
    }

    public function test_owner_is_reminded_once_per_stage_and_told_about_the_payment(): void
    {
        Notification::fake();
        $owner = $this->makeOwnerWithCompany(['trial_started_at' => now()]);
        $company = $owner->company;
        $this->makeOwnerWithCompany();   // no products yet: nothing to remind about
        $count = fn (int $n) => Notification::assertSentTimes(SubscriptionNotice::class, $n);
        $day = function (int $left) use ($company) {
            $this->travelTo($company->trialEndsAt()->subDays($left)->setTime(5, 0));
            $this->artisan('subscription:remind');
            $this->artisan('subscription:remind');
        };

        $day(8);
        $count(0);
        $day(7);
        $day(5);
        $count(1);
        $day(3);
        $day(1);
        $day(0);
        $count(3);
        $day(-1);
        $day(-9);
        $count(4);
        Notification::assertSentTo($owner, SubscriptionNotice::class, fn ($n) => $n->event === 'expired');

        $this->actingAs($this->makeAdmin())->post(route('admin.companies.subscription-payments.store', $company), ['months' => 1, 'amount' => 500000]);
        Notification::assertSentTo($owner, SubscriptionNotice::class, fn ($n) => $n->event === 'paid'
            && str_contains($n->toTelegram($owner), $company->fresh()->paid_until->format('d.m.Y')));
        $this->artisan('subscription:remind');
        $count(5);
    }
}
