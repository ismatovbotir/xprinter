<?php

namespace Tests\Feature;

use App\Models\Lead;
use App\Services\DailyStats;
use App\Services\StatisticsReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class StatisticsTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    private const BROWSER = ['User-Agent' => 'Mozilla/5.0 (iPhone) Mobile Safari/605'];

    private function total(string $metric, ?string $subject = null): int
    {
        return (int) DB::table('daily_stats')->where('metric', $metric)->when($subject, fn ($q) => $q->where('subject', $subject))->sum('total');
    }

    public function test_a_visit_is_counted_once_with_source_device_and_sections(): void
    {
        $product = $this->makeProduct();

        $this->withHeaders(self::BROWSER + ['Referer' => 'https://www.google.com/'])->get(route('catalog'))->assertOk();
        $this->get(route('catalog'));
        $this->get(route('products.show', ['category' => 'receipt', 'slug' => $product->slug]))->assertOk();
        $this->get('/no-such-page');

        $this->assertSame([1, 1, 1, 1, 2], [$this->total('visit'), $this->total('source', 'google'), $this->total('device', 'mobile'),
            $this->total('section', 'product'), $this->total('section')]);
    }

    public function test_bots_and_staff_are_not_counted(): void
    {
        $this->withHeaders(['User-Agent' => 'Googlebot/2.1'])->get(route('catalog'))->assertOk();
        $this->actingAs($this->makeOwnerWithCompany())->withHeaders(self::BROWSER)->get(route('catalog'))->assertOk();

        $this->assertSame(0, DB::table('daily_stats')->count());
    }

    public function test_searches_are_kept_without_personal_data(): void
    {
        $this->makeProduct(['model_number' => 'XP-Q1']);
        $this->withHeaders(self::BROWSER);

        foreach (['XP-Q1', 'Zebra  ZD220', '+998 90 123 45 67', 'me@example.uz'] as $term) {
            $this->get(route('catalog', ['search' => $term]))->assertOk();
        }

        $this->assertSame([1, 1, 1], [$this->total('search', 'xp-q1'), $this->total('search_empty', 'zebra zd220'),
            DB::table('daily_stats')->where('metric', 'search_empty')->count()]);
    }

    public function test_report_follows_requests_from_visit_to_sale(): void
    {
        $company = $this->makeCompany();
        $product = $this->makeProduct();
        $make = fn (array $a) => Lead::create($a + ['company_id' => $company->id, 'product_id' => $product->id, 'name' => 'A', 'phone' => '+998901234567']);
        $make(['status' => 'won']);
        $make(['status' => 'new']);
        $make(['status' => 'spam']);
        $make(['status' => 'won'])->forceFill(['created_at' => now()->subDays(40)])->save();

        $data = (new StatisticsReport(30))->all();
        $this->assertSame([2, 1, 1], array_slice(array_values($data['buyerFunnel']), 2));
        $this->assertSame(2, array_sum(array_column($data['leadTrend'], 'value')));
        $this->assertSame([2, 1, 1], [$data['dealers'][0]->leads, $data['dealers'][0]->waiting, $data['dealers'][0]->won]);
        $this->assertSame(3, array_sum(array_column((new StatisticsReport(365))->all()['leadTrend'], 'value')));
    }

    public function test_dealer_reaction_time_is_saved_on_the_first_step(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $lead = Lead::create(['company_id' => $owner->company_id, 'name' => 'A', 'phone' => '+998901234567']);

        $this->actingAs($owner)->patch(route('marketplace.leads.update', $lead), ['status' => 'in_progress']);
        $first = $lead->fresh()->accepted_at;
        $this->assertNotNull($first);

        $this->travel(2)->hours();
        $this->patch(route('marketplace.leads.update', $lead), ['status' => 'won']);
        $this->assertEquals($first, $lead->fresh()->accepted_at);
    }

    public function test_only_the_admin_opens_and_exports_statistics(): void
    {
        DB::table('daily_stats')->insert(['metric' => 'search_empty', 'subject' => '=cmd', 'date' => now('Asia/Tashkent')->toDateString(), 'total' => 3]);

        foreach (['producer', 'owner'] as $role) {
            $this->actingAs($this->makeUser($role, $role === 'owner' ? $this->makeCompany() : null))->get(route('admin.statistics.index'))->assertForbidden();
        }

        $this->actingAs($this->makeAdmin());
        foreach ([7, 30, 90, 365, 'x'] as $days) {
            $this->get(route('admin.statistics.index', ['days' => $days]))->assertOk()->assertSee('=cmd');
        }
        $this->assertStringContainsString("'=cmd", $this->get(route('admin.statistics.export'))->assertOk()->streamedContent());
    }

    public function test_repair_requests_still_reach_a_center_after_its_subscription_ended(): void
    {
        $city = $this->makeCity();
        $owner = $this->makeOwnerWithCompany(['types' => ['service'], 'trial_started_at' => now()->subYear()]);
        $owner->company->addresses()->create(['city_id' => $city->id, 'user_id' => $owner->id, 'name' => 'Servis']);
        $this->assertFalse($owner->company->subscriptionActive());

        \App\Models\ServiceRequest::create(['region_id' => $city->region_id, 'name' => 'A', 'phone' => '+998901234567', 'problem' => 'x']);
        $this->assertSame(1, \App\Models\ServiceRequest::openForCompany($owner->company)->count());
    }
}
