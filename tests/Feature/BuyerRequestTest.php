<?php

namespace Tests\Feature;

use App\Jobs\SendTelegramMessage;
use App\Livewire\LeadForm;
use App\Livewire\ServiceRequestForm;
use App\Models\Address;
use App\Models\Company;
use App\Models\Lead;
use App\Models\ServiceRequest;
use App\Notifications\LeadWaiting;
use App\Notifications\RegionLeadAvailable;
use App\Services\BuyerRequests;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Livewire\Livewire;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

/** What happens after a buyer sends a request: tracking, the dealer's answer, other dealers. */
class BuyerRequestTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
        Queue::fake();
        Http::fake();
        config(['services.telegram.bot_token' => 't', 'services.telegram.bot_username' => 'xbot', 'services.telegram.webhook_secret' => null]);
    }

    /** Owners work in the cabinet only with Telegram connected. */
    private function dealer(array $company = []): \App\Models\User
    {
        return tap($this->makeOwnerWithCompany($company))->update(['telegram_chat_id' => '900']);
    }

    private function lead(Company $company, array $attrs = []): Lead
    {
        $lead = Lead::create($attrs + ['company_id' => $company->id, 'type' => 'dealer', 'source' => 'partner_page',
            'name' => 'Aziz', 'phone' => '+998901234567', 'message' => 'Kassa uchun', 'status' => 'new', 'lang' => 'uz'])->fresh();

        return $lead;
    }

    private function age(Lead $lead, int $hours): Lead
    {
        Lead::whereKey($lead->id)->update(['created_at' => now()->subHours($hours)]);

        return $lead->fresh();
    }

    private function told(): array
    {
        return Queue::pushed(SendTelegramMessage::class)->map(fn ($job) => $job->text)->values()->all();
    }

    public function test_buyer_gets_a_private_page_and_connects_telegram_without_registration(): void
    {
        $company = $this->makeCompany(['brand' => 'Print Pro', 'phone' => '+998712000000']);
        $form = Livewire::test(LeadForm::class, ['source' => 'partner_page', 'companyId' => $company->id])
            ->set('name', 'Aziz')->set('phone', '901234567')->call('submit')->assertHasNoErrors();

        $lead = Lead::sole();
        $form->assertSet('track', $lead->trackUrl())->assertSet('telegram', "https://t.me/xbot?start=r_{$lead->token}")->assertSee($lead->trackUrl());

        config(['services.google.analytics_id' => 'G-TEST']);
        $page = $this->get($lead->trackUrl())->assertOk()->assertSee('Print Pro')->assertSee('+998712000000')
            ->assertSee('noindex')->assertDontSee('G-TEST')->assertDontSee('901234567');
        $this->assertStringContainsString('no-store', $page->headers->get('Cache-Control'));
        $this->get(route('requests.show', str_repeat('a', 32)))->assertNotFound();

        $this->postJson(route('telegram.webhook'), ['message' => ['chat' => ['id' => 55], 'from' => ['id' => 55], 'text' => "/start r_{$lead->token}"]])->assertNoContent();
        $this->assertSame('55', $lead->fresh()->telegram_chat_id);

        $this->withCookie(BuyerRequests::COOKIE, $lead->token)->get(route('requests.index'))->assertOk()->assertSee($lead->trackUrl());
        $this->withCookie(BuyerRequests::COOKIE, 'junk')->get(route('requests.index'))->assertOk()->assertDontSee($lead->token);
    }

    public function test_dealers_answer_reaches_the_buyer_in_the_buyers_language(): void
    {
        $owner = $this->dealer(['brand' => 'Print Pro']);
        $lead = $this->lead($owner->company, ['telegram_chat_id' => '55', 'lang' => 'ru']);

        $this->actingAs($owner)->get(route('marketplace.leads.show', $lead))->assertOk()->assertSee('name="reply"', false);
        $save = ['status' => 'new', 'reply' => "Bor <b>1 250 000</b>"];
        $this->patch(route('marketplace.leads.update', $lead), $save)->assertRedirect();

        $lead->refresh();
        $this->assertSame('in_progress', $lead->status);
        $this->assertNotNull($lead->accepted_at);
        $this->assertCount(1, $this->told());
        $this->assertStringContainsString('ответ на вашу заявку', $this->told()[0]);
        $this->assertStringContainsString($lead->trackUrl(), $this->told()[0]);

        // Saving again without a new answer does not repeat the message.
        $this->patch(route('marketplace.leads.update', $lead), ['status' => 'in_progress'] + $save);
        $this->assertCount(1, $this->told());

        $this->get($lead->trackUrl())->assertSee('Bor &lt;b&gt;1 250 000', false);
        $this->patch(route('marketplace.leads.update', $lead), ['status' => 'spam', 'reply' => 'x']);
        $this->assertCount(1, $this->told());
    }

    public function test_silent_dealer_is_reminded_and_the_buyer_goes_to_other_dealers(): void
    {
        $owner = $this->dealer(['brand' => 'Silent']);
        $city = $this->makeCity();
        $other = $this->dealer(['brand' => 'Fast']);
        Address::create(['company_id' => $other->company_id, 'city_id' => $city->id, 'name' => 'Shop']);
        $lead = $this->age($this->lead($owner->company, ['telegram_chat_id' => '55']), 4);
        $url = $lead->trackUrl();

        $this->post(route('requests.pass-on', $lead->token), ['region_id' => $city->region_id]);   // too early
        $this->assertSame(1, Lead::count());

        $this->artisan('leads:remind-waiting');
        $this->artisan('leads:remind-waiting');
        Notification::assertSentToTimes($owner, LeadWaiting::class, 1);
        $this->assertSame([], $this->told());

        $this->age($lead, 25);
        $this->artisan('leads:remind-waiting');
        $this->artisan('leads:remind-waiting');
        $this->assertCount(1, $this->told());

        $this->get($url)->assertSee('name="region_id"', false);
        $this->post(route('requests.pass-on', $lead->token), ['region_id' => ''])->assertSessionHasErrors('region_id');
        $this->post(route('requests.pass-on', $lead->token), ['region_id' => $city->region_id])->assertRedirect($url);

        $new = Lead::latest('id')->first();
        $this->assertSame(['region', null, 'new', '55', 'Kassa uchun'], [$new->type, $new->company_id, $new->status, $new->telegram_chat_id, $new->message]);
        $this->assertSame($url, $new->trackUrl());
        $this->assertSame(['lost', null], [$lead->fresh()->status, $lead->fresh()->token]);
        Notification::assertSentTo($other, RegionLeadAvailable::class);

        // Pressing twice makes no second request.
        $this->post(route('requests.pass-on', $new->token), ['region_id' => $city->region_id]);
        $this->assertSame(2, Lead::count());

        $this->actingAs($other)->post(route('marketplace.leads.accept', $new))->assertRedirect();
        $this->assertStringContainsString('Fast', $this->told()[1]);
        $this->get($url)->assertSee('Fast');
        $this->actingAs($owner)->get(route('marketplace.leads.show', $lead))->assertOk()->assertSee(__('track.passed_dealer'));
    }

    public function test_refused_request_can_be_passed_on_at_once(): void
    {
        $owner = $this->dealer();
        $lead = $this->lead($owner->company, ['telegram_chat_id' => '55']);
        $this->assertFalse($lead->canPassOn());

        $this->actingAs($owner)->patch(route('marketplace.leads.update', $lead), ['status' => 'lost']);
        $this->assertTrue($lead->fresh()->canPassOn());
        $this->assertStringContainsString('boshqa dilerlarga', $this->told()[0]);
    }

    public function test_service_request_is_followed_the_same_way(): void
    {
        $city = $this->makeCity();
        $owner = $this->dealer(['types' => ['service'], 'brand' => 'Usta']);
        Address::create(['company_id' => $owner->company_id, 'city_id' => $city->id, 'name' => 'Servis']);

        Livewire::test(ServiceRequestForm::class)->set('productId', 'other')->set('modelText', 'XP-1')->set('regionId', (string) $city->region_id)
            ->set('problem', 'Qogoz chiqmayapti')->set('name', 'Aziz')->set('phone', '901234567')->call('submit')->assertHasNoErrors()
            ->assertSet('track', fn ($url) => $url === ServiceRequest::sole()->trackUrl());

        $item = ServiceRequest::sole();
        $item->update(['telegram_chat_id' => '55']);
        $this->actingAs($owner)->post(route('marketplace.service.accept', $item))->assertRedirect();
        $this->get(route('marketplace.service.show', $item))->assertOk();
        $this->patch(route('marketplace.service.update', $item), ['status' => 'repaired', 'warranty' => 'no', 'center_note' => 'ichki', 'reply' => 'Olib keting']);

        $this->assertCount(2, $this->told());
        $this->assertStringContainsString('Tayyor', $this->told()[1]);
        $this->assertStringContainsString('Olib keting', $this->told()[1]);
        $this->get($item->trackUrl())->assertOk()->assertSee('Olib keting')->assertDontSee('ichki');
    }
}
