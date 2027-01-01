<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Notifications\CompanyApplied;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

/** Company form at sign-up: hippo.uz autofill, VAT left to the admin, admin alert. */
class DealerSignupTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    private function configureHippo(): void
    {
        config(['services.hippo' => ['url' => 'https://hippo.test/api', 'token' => 'secret', 'username' => null, 'password' => null]]);
    }

    private function payload(array $extra = []): array
    {
        return $extra + [
            'name' => 'PRINT MCHJ', 'brand' => 'Print', 'inn' => '305123456', 'phone' => '+998901234567',
            'types' => ['retail'], 'city_id' => $this->makeCity()->id,
        ];
    }

    public function test_inn_lookup_fills_company_and_is_cached(): void
    {
        $this->configureHippo();
        Http::fake(['hippo.test/*' => Http::response(['short_name' => '&quot;RSG&quot; MCHJ', 'director' => 'Aliyev A.',
            'address' => 'Chilonzor 1', 'vat_reg_code' => '326', 'district_id' => 2605, 'status_code' => 0])]);
        $city = $this->makeCity();
        $city->region->translations()->create(['lang' => 'uz', 'name' => 'Toshkent shahri']);
        $owner = $this->makeUser('owner');

        foreach ([1, 2] as $_) {
            $this->actingAs($owner)->getJson(route('marketplace.onboarding.company-info', ['inn' => '303 414 502']))
                ->assertOk()->assertJson(['status' => 'found', 'name' => '"RSG" MCHJ', 'address' => 'Chilonzor 1',
                    'vat_payer' => true, 'region_id' => $city->region_id, 'active' => true]);
        }

        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => $r->url() === 'https://hippo.test/api/company/get/303414502' && $r->hasHeader('Authorization', 'Basic secret'));
    }

    public function test_register_vat_code_and_branch_point_are_saved(): void
    {
        $this->configureHippo();
        Http::fake(['hippo.test/*' => Http::response(['inn' => '305123456', 'short_name' => 'PRINT MCHJ', 'vat_reg_code' => '326070094084',
            'district_id' => '2605', 'status_code' => 0, 'branches' => [
                ['is_deleted' => true, 'latitude' => '40.1', 'longitude' => '67.8'],
                ['is_deleted' => false, 'latitude' => 'abc', 'longitude' => '69.2'],
                ['is_deleted' => false, 'name' => 'PRINT OMBOR', 'address' => 'Ko&#039;kcha 143', 'latitude' => '41.32144293160113', 'longitude' => '69.20149866324205'],
            ]])]);
        Notification::fake();
        $owner = $this->makeUser('owner');

        $this->actingAs($owner)->getJson(route('marketplace.onboarding.company-info', ['inn' => '305123456']))
            ->assertOk()->assertJson(['vat_payer' => true])->assertJsonMissingPath('branch');
        $this->actingAs($owner)->post(route('marketplace.onboarding.store'), $this->payload())->assertRedirect(route('marketplace.pending'));

        $company = Company::firstOrFail();
        $this->assertSame(['pending', 'payer', null], [$company->status, $company->vat_status, $company->vat_requested_at]);
        $address = $company->addresses()->firstOrFail();
        $this->assertSame(['PRINT OMBOR', "Ko'kcha 143", '41.321443, 69.201499', 41.321443, 69.201499],
            [$address->name, $address->description, $address->location, $address->latitude, $address->longitude]);
    }

    public function test_admin_approves_the_application_with_the_telegram_button(): void
    {
        Notification::fake();
        $admin = $this->makeAdmin();
        $admin->forceFill(['telegram_chat_id' => '77'])->save();
        $owner = $this->makeUser('owner');
        $this->actingAs($owner)->post(route('marketplace.onboarding.store'), $this->payload(['address' => 'Navoiy 1']))->assertRedirect();
        $company = Company::firstOrFail();
        $this->app['auth']->forgetGuards();
        // Switched on only now: with a bot, the owner would first have to link Telegram.
        config(['services.telegram.bot_token' => 'test-token', 'services.telegram.bot_username' => 'xp_test_bot']);
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => true])]);

        $notice = new CompanyApplied($company, $owner);
        $this->assertStringContainsString('Manzil: Navoiy 1', $notice->toTelegram($admin));
        $button = json_decode($notice->telegramExtra()['reply_markup'], true)['inline_keyboard'];
        $this->assertSame([[['text' => '✅ Tasdiqlash', 'callback_data' => "co:ok:{$company->id}:305123456"]]], $button);

        $press = fn (string $data, int $from = 77, int $chat = 77) => $this->postJson(route('telegram.webhook'), ['callback_query' => [
            'id' => 'cb', 'from' => ['id' => $from], 'data' => $data, 'message' => ['message_id' => 5, 'chat' => ['id' => $chat]],
        ]])->assertNoContent();

        // A stranger, a group chat and a button for another INN change nothing.
        $press($button[0][0]['callback_data'], 88, 88);
        $press($button[0][0]['callback_data'], 77, -100);
        $press("co:ok:{$company->id}:999999999");
        $this->assertSame('pending', $company->fresh()->status);

        $press($button[0][0]['callback_data']);
        $this->assertSame('approved', $company->fresh()->status);
        Notification::assertSentTo($owner, \App\Notifications\CompanyStatusChanged::class);
        $last = collect(Http::recorded())->last()[0];
        $this->assertStringContainsString('editMessageText', $last->url());
        $this->assertStringContainsString('tasdiqlandi', $last->data()['text']);
    }

    public function test_lookup_failure_lets_the_owner_type_everything(): void
    {
        $this->configureHippo();
        Http::fake(['hippo.test/*' => Http::response('', 500)]);
        Notification::fake();
        $owner = $this->makeUser('owner');

        $this->actingAs($owner)->getJson(route('marketplace.onboarding.company-info', ['inn' => '303414502']))
            ->assertOk()->assertExactJson(['status' => 'unavailable']);
        $this->actingAs($owner)->getJson(route('marketplace.onboarding.company-info', ['inn' => '123']))->assertUnprocessable();

        $this->actingAs($owner)->post(route('marketplace.onboarding.store'), $this->payload())->assertRedirect(route('marketplace.pending'));
        $this->assertNull(Company::firstOrFail()->registry_data);
    }

    public function test_declared_vat_waits_for_admin_and_admins_are_alerted(): void
    {
        Notification::fake();
        $admin = $this->makeAdmin();
        $owner = $this->makeUser('owner');

        $this->actingAs($owner)->post(route('marketplace.onboarding.store'),
            $this->payload(['vat_claimed' => 'payer', 'vat_status' => 'payer', 'status' => 'approved', 'address' => 'Navoiy 1']))
            ->assertRedirect(route('marketplace.pending'));

        $company = Company::firstOrFail();
        $this->assertSame(['pending', 'non_payer', 'payer', 'PRINT MCHJ'],
            [$company->status, $company->vat_status, $company->vat_claimed, $company->name]);
        $this->assertDatabaseHas('addresses', ['company_id' => $company->id, 'description' => 'Navoiy 1']);

        Notification::assertSentTo($admin, CompanyApplied::class, fn ($n) => str_contains($n->toTelegram($admin), '305123456'));
        Notification::assertNotSentTo($owner, CompanyApplied::class);
        $this->actingAs($admin)->get(route('admin.companies.show', $company))->assertOk()->assertSee('Diler aytgani');
    }

    public function test_older_account_is_asked_for_personal_data(): void
    {
        Notification::fake();
        $owner = $this->makeUser('owner', null, ['last_name' => null, 'phone' => null]);

        $this->actingAs($owner)->get(route('marketplace.onboarding'))->assertOk()->assertSee('name="mobile"', false);
        $this->actingAs($owner)->post(route('marketplace.onboarding.store'), $this->payload())->assertSessionHasErrors(['last_name', 'mobile']);
        $this->actingAs($owner)->post(route('marketplace.onboarding.store'),
            $this->payload(['first_name' => 'Ali', 'last_name' => 'Valiyev', 'mobile' => '93 555 00 11']))
            ->assertRedirect(route('marketplace.pending'));

        $this->assertSame('+998935550011', $owner->fresh()->phone);
    }
}
