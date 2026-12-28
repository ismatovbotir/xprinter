<?php

namespace Tests\Feature;

use App\Http\Controllers\DevRoleSwitchController;
use App\Livewire\LeadForm;
use App\Models\Lead;
use App\Models\PartnerTerm;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\User;
use App\Support\SampleData;
use Database\Seeders\UzbekistanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

/** Outside local the role switcher shows an admin sample cabinets only: no real user's cabinet, nothing saved. */
class EmulationTest extends TestCase
{
    use RefreshDatabase, MakesCompanies;

    private User $admin;

    private User $owner;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(UzbekistanSeeder::class);
        $this->admin = $this->makeAdmin();
        $this->owner = $this->makeOwnerWithCompany();
        $this->product = $this->makeProduct(['model_number' => 'XP-SAMPLE']);
    }

    private function open(string $role): void
    {
        $this->actingAs($this->admin)->post('/_dev/switch-role', ['role' => $role, 'user_id' => $this->owner->id])->assertRedirect();
    }

    private function counts(): array
    {
        return collect(['users', 'companies', 'addresses', 'company_products', 'prices', 'leads', 'service_requests', 'product_serials', 'jobs', 'daily_stats', 'cache'])
            ->mapWithKeys(fn ($t) => [$t => DB::table($t)->count()])->all();
    }

    public function test_every_role_shows_sample_data_and_leaves_nothing_behind(): void
    {
        $this->open('owner');
        $before = $this->counts();

        $pages = [
            'owner' => ['/marketplace', '/marketplace/assortiment', '/marketplace/assortiment/create', '/marketplace/leads', '/marketplace/service', '/marketplace/team',
                '/marketplace/company', '/marketplace/locations', '/marketplace/billing', '/marketplace/rate', '/marketplace/parts', '/profile'],
            'user' => ['/marketplace', '/marketplace/assortiment', '/marketplace/leads', '/marketplace/service'],
            'producer' => ['/producer', '/producer/serials', '/producer/serials/import', '/producer/partners', '/producer/messages'],
            'client' => ['/', '/catalog', '/requests', '/requests/'.SampleData::BUYER_TOKENS[0], '/partners'],
        ];
        foreach ($pages as $role => $urls) {
            $this->open($role);
            foreach ($urls as $url) {
                $this->get($url)->assertOk()->assertSee('emulation-bar', false)->assertDontSee($this->owner->email);
                $this->assertAuthenticatedAs($this->admin);
            }
        }

        $this->assertSame($before, $this->counts());
        $this->get('/requests')->assertSee('XP-SAMPLE');
    }

    public function test_real_requests_and_serials_cannot_be_read(): void
    {
        $region = DB::table('cities')->orderBy('id')->value('region_id');
        $real = Lead::create(['type' => 'region', 'source' => 'region_form', 'region_id' => $region, 'name' => 'Real Buyer', 'phone' => '+998907654321']);
        ProductSerial::create(['product_id' => $this->product->id, 'serial_number' => 'REAL-1']);

        $this->open('owner');
        $this->get('/marketplace/leads')->assertOk()->assertSee('Namuna xaridor')->assertDontSee('Real Buyer');
        $this->get("/marketplace/leads/{$real->id}")->assertNotFound();
        $this->get("/requests/{$real->token}")->assertNotFound();
        $this->get('/admin')->assertForbidden();

        $this->open('producer');
        $this->get('/producer/serials')->assertSee('SAMPLE-0000')->assertDontSee('REAL-1');

        $this->open('admin');
        $this->assertSame(1, Lead::count());
        $this->get('/admin/leads')->assertOk()->assertSee('Real Buyer')->assertDontSee('Namuna xaridor');
    }

    public function test_links_to_sample_records_keep_working(): void
    {
        $this->open('owner');
        $this->get('/marketplace/leads');
        $ids = session('emulation.ids');

        // A real request may take the same number meanwhile: the sample one steps aside.
        $this->get("/marketplace/leads/{$ids['lead1']}")->assertOk()->assertSee('Namuna xaridor');
        $this->get("/marketplace/assortiment/{$ids['item0']}/edit")->assertOk();
        $real = Lead::create(['type' => 'dealer', 'source' => 'product_page', 'company_id' => $this->owner->company_id, 'name' => 'Real Buyer', 'phone' => '+998907654321']);
        $this->get('/marketplace/leads')->assertOk()->assertDontSee('Real Buyer');
        $this->get("/marketplace/leads/{$real->id}")->assertNotFound();
    }

    public function test_visitors_never_see_the_sample_dealer(): void
    {
        config(['cache.default' => 'array']);
        $this->open('client');
        $this->get('/')->assertOk();
        $this->get('/partners')->assertSee('Namuna diler');
        $this->assertSame('array', config('cache.default'));

        $this->post('/_dev/switch-role', ['role' => 'guest']);
        $this->assertGuest();
        $this->get('/partners')->assertOk()->assertDontSee('Namuna');
        $this->get('/')->assertOk()->assertDontSee('Namuna');
        $this->get('/requests/'.SampleData::BUYER_TOKENS[0])->assertNotFound();
    }

    public function test_forms_and_livewire_actions_are_refused(): void
    {
        $this->open('owner');
        $this->from('/profile')->put('/profile', ['name' => 'Hacked', 'lang' => 'ru'])->assertRedirect('/profile')->assertSessionHas('emulation_blocked');
        $this->post('/marketplace/team', ['name' => 'X', 'email' => 'x@example.com'])->assertSessionHas('emulation_blocked');
        $this->postJson('/onboarding/state', ['action' => 'visit', 'panel' => 'marketplace'])->assertForbidden();
        $this->assertNotSame('Hacked', $this->admin->fresh()->name);

        $snapshot = json_encode(Livewire::test(LeadForm::class)->snapshot);
        $call = fn (string $method, array $params = []) => $this->withHeaders(['X-Livewire' => '1'])->postJson(Livewire::getUpdateUri(), [
            'components' => [['snapshot' => $snapshot, 'updates' => (object) [], 'calls' => [['method' => $method, 'params' => $params, 'path' => '']]]],
        ]);
        $call('submit')->assertForbidden()->assertHeader('X-Emulation');
        $call('pick', ['region'])->assertOk();
        $this->assertSame(0, Lead::count());
    }

    public function test_language_changes_only_the_sample(): void
    {
        $this->open('owner');
        $this->get('/lang/en');
        $this->get('/marketplace')->assertSee('nothing is saved');
        $this->assertSame('uz', $this->admin->fresh()->lang);
    }

    public function test_unaccepted_terms_do_not_hide_the_sample_cabinet(): void
    {
        PartnerTerm::create(['version' => '9.0', 'status' => 'draft'])->publish();
        $this->open('owner');
        $this->get('/marketplace')->assertOk();
    }

    public function test_logout_returns_to_the_admin_panel(): void
    {
        $this->open('owner');
        $this->post('/logout')->assertRedirect('/admin');
        $this->assertAuthenticatedAs($this->admin);
        $this->get('/admin')->assertOk()->assertDontSee('emulation-bar', false);
        $this->get('/lang/ru');
        $this->assertSame('ru', $this->admin->fresh()->lang);
    }

    public function test_only_admins_can_use_it(): void
    {
        $this->actingAs($this->owner)->withSession(['emulation.role' => 'producer']);
        $this->get('/producer')->assertForbidden();
        $this->post('/_dev/switch-role', ['role' => 'producer'])->assertNotFound();
        $this->get('/marketplace')->assertOk()->assertDontSee('dev-rs', false);
    }

    public function test_an_old_session_inside_a_real_cabinet_is_ended(): void
    {
        $this->actingAs($this->owner)->withSession([DevRoleSwitchController::IMPERSONATOR_KEY => $this->admin->id]);
        $this->get('/marketplace')->assertRedirect('/');
        $this->assertGuest();
    }
}
