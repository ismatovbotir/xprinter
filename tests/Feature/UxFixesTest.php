<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

/** Findings of the UX check that are easy to break again. */
class UxFixesTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    public function test_pages_do_not_promise_telegram_while_it_is_switched_off(): void
    {
        $company = $this->makeCompany(['status' => 'pending']);
        $owner = $this->makeUser('owner', $company, ['telegram_chat_id' => '5']);

        $this->get('/partners/join')->assertOk()->assertSee(__('front.benefit_leads_text', [], 'uz'))->assertDontSee(__('front.benefit_leads_text_plain', [], 'uz'));
        $this->actingAs($owner)->get('/marketplace/pending')->assertOk()->assertSee(__('cabinet.review_time_tg', [], 'uz'));

        SiteSetting::current()->update(['notify_telegram' => false, 'notify_mail' => false]);
        SiteSetting::forgetCache();

        $this->get('/partners/join')->assertOk()->assertSee(__('front.benefit_leads_text_plain', [], 'uz'))
            ->assertSee(__('join.faq.approve.a_plain', [], 'uz'))->assertDontSee(__('join.faq.approve.a', [], 'uz'));
        $this->get('/marketplace/pending')->assertOk()->assertSee(__('cabinet.review_time_here', [], 'uz'));
    }

    public function test_avatar_shows_a_whole_cyrillic_letter_and_profile_fields_have_labels(): void
    {
        $this->actingAs($this->makeUser('admin', null, ['name' => 'шухрат']))->get('/profile')->assertOk()
            ->assertSeeInOrder(['user-avatar', 'Ш'])->assertDontSee("\u{FFFD}", false)
            ->assertSee('<h1 class="page-title">', false)->assertSee('for="f-phone"', false)->assertSee('id="f-phone"', false);
    }
}
