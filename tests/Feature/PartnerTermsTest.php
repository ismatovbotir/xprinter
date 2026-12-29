<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\PartnerTerm;
use App\Notifications\PartnerTermsPublished;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class PartnerTermsTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    private function makeTerm(string $version = '1.0', bool $published = true): PartnerTerm
    {
        $term = PartnerTerm::create(['version' => $version, 'status' => 'draft']);
        foreach (['uz', 'ru', 'en'] as $lang) {
            $term->translations()->create(['lang' => $lang, 'title' => "Shartlar $lang", 'body' => "<p>Matn $version $lang</p>"]);
        }
        if ($published) {
            $term->publish();
        }

        return $term->fresh();
    }

    private function onboardingPayload(array $extra = []): array
    {
        return [
            'name' => 'OOO Print Master', 'brand' => 'Print Master', 'inn' => '305123456', 'phone' => '+998901234567',
            'types' => ['retail'], 'city_id' => $this->makeCity()->id,
        ] + $extra;
    }

    public function test_without_published_terms_nothing_is_required(): void
    {
        $this->makeTerm('1.0', published: false);
        $owner = $this->makeOwnerWithCompany();

        $this->assertNull(PartnerTerm::current());
        $this->actingAs($owner)->get('/marketplace')->assertOk();
        $this->actingAs($this->makeUser('owner'))->post(route('marketplace.onboarding.store'), $this->onboardingPayload())
            ->assertRedirect(route('marketplace.pending'));
    }

    public function test_onboarding_requires_and_records_acceptance(): void
    {
        $term = $this->makeTerm();
        $owner = $this->makeUser('owner');

        $this->actingAs($owner)->post(route('marketplace.onboarding.store'), $this->onboardingPayload())
            ->assertSessionHasErrors('terms');
        $this->assertDatabaseCount('companies', 0);

        $this->actingAs($owner)->post(route('marketplace.onboarding.store'), $this->onboardingPayload(['terms' => '1']))
            ->assertRedirect(route('marketplace.pending'));

        $company = Company::where('inn', '305123456')->firstOrFail();
        $this->assertDatabaseHas('company_agreements', ['company_id' => $company->id, 'partner_term_id' => $term->id, 'user_id' => $owner->id]);
        $this->assertFalse($company->needsTermsAcceptance());
    }

    public function test_owner_is_sent_to_terms_until_accepted_and_staff_keep_working(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $staff = $this->makeUser('user', $owner->company);
        $term = $this->makeTerm();

        $this->actingAs($owner)->get('/marketplace')->assertRedirect(route('marketplace.terms.show'));
        $this->actingAs($owner)->get(route('marketplace.terms.show'))->assertOk()->assertSee('Matn 1.0 uz', false);
        $this->actingAs($staff)->get('/marketplace')->assertOk()->assertSee('Hamkorlik shartlari yangilandi');

        // Staff cannot accept on the company's behalf
        $this->actingAs($staff)->post(route('marketplace.terms.accept'), ['version' => '1.0', 'agree' => '1'])->assertForbidden();

        $this->actingAs($owner)->post(route('marketplace.terms.accept'), ['version' => '1.0'])->assertSessionHasErrors('agree');
        $this->actingAs($owner)->post(route('marketplace.terms.accept'), ['version' => '1.0', 'agree' => '1'])
            ->assertRedirect(route('marketplace.dashboard'));

        $this->assertDatabaseHas('company_agreements', ['company_id' => $owner->company_id, 'partner_term_id' => $term->id]);
        $this->actingAs($owner)->get('/marketplace')->assertOk();
    }

    public function test_accepting_a_stale_version_is_refused(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $this->makeTerm('1.0');
        $this->travel(1)->minutes();
        $this->makeTerm('1.1');

        $this->actingAs($owner)->post(route('marketplace.terms.accept'), ['version' => '1.0', 'agree' => '1'])
            ->assertSessionHasErrors('version');
        $this->assertDatabaseCount('company_agreements', 0);
    }

    public function test_admin_publishes_new_version_and_owners_must_reaccept(): void
    {
        Notification::fake();
        $admin = $this->makeAdmin();
        $owner = $this->makeOwnerWithCompany();
        $v1 = $this->makeTerm('1.0');
        $owner->company->acceptTerms($v1, $owner);

        $this->actingAs($admin)->get(route('admin.terms.create'))->assertOk()->assertSee('1.1');

        $payload = ['version' => '1.1', 'changes' => 'Javob muddati'];
        foreach (['uz', 'ru', 'en'] as $l) {
            $payload["title_$l"] = "T $l";
            $payload["body_$l"] = "<p>Yangi $l</p>";
        }
        $this->actingAs($admin)->post(route('admin.terms.store'), $payload)->assertRedirect();
        $v2 = PartnerTerm::where('version', '1.1')->firstOrFail();
        $this->assertSame('1.0', PartnerTerm::current()->version, 'a draft does not replace the current version');

        $this->travel(1)->minutes();
        $this->actingAs($admin)->post(route('admin.terms.publish', $v2))->assertRedirect(route('admin.terms.index'));

        $this->assertSame('1.1', PartnerTerm::current()->version);
        Notification::assertSentTo($owner, PartnerTermsPublished::class);
        $this->actingAs($owner)->get('/marketplace')->assertRedirect(route('marketplace.terms.show'));
        $this->actingAs($admin)->get(route('admin.terms.index'))->assertOk()->assertSee($owner->company->displayName());
    }

    public function test_published_versions_are_immutable(): void
    {
        $admin = $this->makeAdmin();
        $term = $this->makeTerm();

        $this->actingAs($admin)->put(route('admin.terms.update', $term), ['version' => '1.0'])->assertForbidden();
        $this->actingAs($admin)->delete(route('admin.terms.destroy', $term))->assertForbidden();
        $this->actingAs($admin)->post(route('admin.terms.publish', $term))->assertStatus(422);
    }

    public function test_public_page_shows_current_and_archived_versions(): void
    {
        $this->get(route('partners.terms'))->assertNotFound();

        $this->makeTerm('1.0');
        $this->travel(1)->minutes();
        $this->makeTerm('1.1');
        $this->makeTerm('2.0-draft', published: false);

        $this->get(route('partners.terms'))->assertOk()->assertSee('Matn 1.1 uz', false);
        $this->get(route('partners.terms', ['v' => '1.0']))->assertOk()->assertSee('Matn 1.0 uz', false)->assertSee('noindex', false);
        $this->get(route('partners.terms', ['v' => '2.0-draft']))->assertNotFound();
    }

    public function test_non_admin_cannot_manage_terms(): void
    {
        $this->actingAs($this->makeOwnerWithCompany())->get(route('admin.terms.index'))->assertForbidden();
    }

    public function test_cleaning_never_breaks_a_letter(): void
    {
        // Every position of a two-byte letter around the parser's block border.
        foreach ([0, 1] as $shift) {
            $html = '<p>'.str_repeat('a', $shift).str_repeat('Ж', 6000).' <a href="/?q=чек">o‘z</a></p>';
            $clean = \App\Support\SafeHtml::clean($html);
            $this->assertSame(strip_tags($html), strip_tags($clean));
        }
    }

    public function test_seeded_sample_is_a_complete_draft_until_the_admin_publishes_it(): void
    {
        $this->seed(\Database\Seeders\PartnerTermsSeeder::class);
        $this->seed(\Database\Seeders\PartnerTermsSeeder::class);

        $term = PartnerTerm::sole();
        $this->assertFalse($term->isPublished());
        $this->assertNull(PartnerTerm::current());
        $this->assertSame(['en', 'ru', 'uz'], $term->translations->pluck('lang')->sort()->values()->all());
        foreach ($term->translations as $t) {
            $this->assertSame(12, substr_count($t->body, '<h2>'));
            $clean = \App\Support\SafeHtml::clean($t->body);
            $text = fn ($html) => preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES));
            $this->assertSame($text($t->body), $text($clean), 'nothing is lost on the page');
            $this->assertSame(substr_count($t->body, '<li>'), substr_count($clean, '<li>'));
        }

        $term->publish();
        $this->actingAs($this->makeOwnerWithCompany())->get(route('marketplace.terms.show'))->assertOk()->assertSee('Telegram botini ulaydi');
    }
}
