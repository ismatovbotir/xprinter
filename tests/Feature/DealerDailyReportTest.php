<?php

namespace Tests\Feature;

use App\Models\CompanyProduct;
use App\Models\Lead;
use App\Notifications\DealerDailyReport;
use App\Services\DealerDailyStats;
use App\Services\PageViews;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class DealerDailyReportTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    private const BROWSER = ['User-Agent' => 'Mozilla/5.0 (Macintosh) Safari/605'];

    public function test_visits_count_once_per_visitor_and_skip_bots_and_dealers(): void
    {
        $product = $this->makeProduct();
        $owner = $this->makeOwnerWithCompany();
        $url = route('products.show', ['category' => 'receipt', 'slug' => $product->slug]);

        $this->withHeaders(self::BROWSER)->get($url)->assertOk();
        $this->get($url)->assertOk();
        $this->assertSame(1, (int) DB::table('page_views')->sum('views'));

        $this->flushSession();
        $this->get($url)->assertOk();
        $this->get(route('partners.show', $owner->company->slug))->assertOk();
        $this->assertSame(2, (int) DB::table('page_views')->where('type', 'product')->value('views'));
        $this->assertSame(1, (int) DB::table('page_views')->where('type', 'partner')->value('views'));

        $this->flushSession();
        $this->withHeaders(['User-Agent' => 'Googlebot/2.1'])->get($url)->assertOk();
        $this->withHeaders(self::BROWSER)->actingAs($owner)->get($url)->assertOk();
        $this->assertSame(3, (int) DB::table('page_views')->sum('views'));
    }

    public function test_report_goes_to_active_owners_with_something_to_report(): void
    {
        Notification::fake();
        $day = now(PageViews::TIMEZONE)->subDay();
        $product = $this->makeProduct();
        $owner = $this->makeOwnerWithCompany();
        CompanyProduct::create(['company_id' => $owner->company_id, 'product_id' => $product->id, 'is_available' => true]);
        DB::table('page_views')->insert([
            ['type' => 'product', 'subject_id' => (string) $product->id, 'date' => $day->toDateString(), 'views' => 7],
            ['type' => 'partner', 'subject_id' => $owner->company_id, 'date' => $day->toDateString(), 'views' => 3],
        ]);
        $lead = Lead::create(['company_id' => $owner->company_id, 'type' => 'dealer', 'source' => 'partner_page', 'name' => 'Ali', 'phone' => '+998900000000', 'status' => 'new']);
        // 00:30 in Tashkent is still the previous day in UTC.
        $lead->forceFill(['created_at' => $day->copy()->startOfDay()->addMinutes(30)->utc()])->save();

        // No activity yesterday, only an old unanswered request: no report.
        $quiet = $this->makeOwnerWithCompany();
        Lead::create(['company_id' => $quiet->company_id, 'type' => 'dealer', 'source' => 'partner_page', 'name' => 'Old', 'phone' => '+998900000001', 'status' => 'new'])
            ->forceFill(['created_at' => $day->copy()->subDays(5)->utc()])->save();
        $pending = $this->makeOwnerWithCompany(['status' => 'pending']);
        $optedOut = $this->makeUser('owner', $owner->company, ['daily_report' => false]);

        $this->artisan('reports:dealer-daily')->assertSuccessful();

        $stats = DealerDailyStats::for($owner->company, $day->toDateString());
        $this->assertSame([7, 3, 1, 1, [$product->model_number => 7]],
            [$stats['product_views'], $stats['page_views'], $stats['leads'], $stats['waiting'], $stats['top']]);
        Notification::assertSentTo($owner, DealerDailyReport::class,
            fn ($n) => str_contains($n->toTelegram($owner), "{$product->model_number}: 7") && $n->toMail($owner));
        Notification::assertNotSentTo([$quiet, $pending, $optedOut], DealerDailyReport::class);
    }

    public function test_owner_can_turn_the_report_off(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $this->actingAs($owner)->get(route('profile.edit'))->assertOk()->assertSee('daily_report', false);
        $this->actingAs($owner)->put(route('profile.update'), ['name' => 'A', 'lang' => 'uz', 'phone' => '90 111 22 33', 'daily_report' => '0'])->assertSessionHasNoErrors();
        $this->assertFalse($owner->fresh()->daily_report);
        $this->assertSame('+998901112233', $owner->fresh()->phone);
    }
}
