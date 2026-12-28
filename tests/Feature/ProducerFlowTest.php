<?php

namespace Tests\Feature;

use App\Models\ProductSerial;
use App\Services\SerialImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class ProducerFlowTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    public function test_producer_has_a_profile_and_can_change_the_password(): void
    {
        $producer = $this->makeUser('producer', null, ['password' => 'Old-secret-1', 'lang' => 'en']);

        $this->actingAs($producer)->get(route('profile.edit'))->assertOk()
            ->assertSee(route('producer.serials.index'))->assertDontSee(route('marketplace.leads.index'));

        $this->put(route('profile.password'), ['current_password' => 'Old-secret-1', 'password' => 'New-secret-22', 'password_confirmation' => 'New-secret-22'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('New-secret-22', $producer->fresh()->password));
    }

    public function test_pages_follow_the_producers_language_and_hide_dealer_names(): void
    {
        $company = $this->makeCompany(['name' => 'Secret Trade', 'brand' => 'Secretbrand', 'types' => ['retail', 'service']]);
        ProductSerial::create(['product_id' => $this->makeProduct()->id, 'serial_number' => 'SN1000', 'status' => 'available']);

        foreach (['uz' => 'Seriya raqamlari', 'ru' => 'Серийные номера', 'en' => 'Serial numbers'] as $lang => $word) {
            $producer = $this->makeUser('producer', null, ['lang' => $lang]);
            foreach (['dashboard', 'serials.index', 'serials.import'] as $page) {
                $html = $this->actingAs($producer)->get(route("producer.{$page}"))->assertOk()->assertSee($word)
                    ->assertDontSee('Secret Trade')->assertDontSee('Secretbrand')->getContent();
                $this->assertDoesNotMatchRegularExpression('/producer\.[a-z]+_?[a-z]*/', strip_tags(preg_replace('~<(style|script).*?</\1>~s', '', $html)), "{$lang} {$page}");
            }
        }
    }

    public function test_dashboard_counts_dealers_by_region_and_nothing_can_be_managed(): void
    {
        $city = $this->makeCity();
        $city->region->translations()->create(['lang' => 'en', 'name' => 'Samarkand region']);
        $company = $this->makeCompany(['types' => ['retail']]);
        foreach ([1, 2] as $i) {
            $company->addresses()->create(['city_id' => $city->id, 'name' => "Office {$i}"]);
        }
        $this->makeCompany();                                                  // no address
        $this->makeCompany(['status' => 'pending'])->addresses()->create(['city_id' => $city->id, 'name' => 'X']);

        $this->actingAs($this->makeUser('producer', null, ['lang' => 'en']))->get(route('producer.dashboard'))->assertOk()
            ->assertSee('Samarkand region')->assertDontSee($company->id)
            ->assertViewHas('byRegion', fn ($rows) => $rows->firstWhere('name', 'Samarkand region')['count'] === 1)
            ->assertViewHas('noRegion', 1);

        $this->get('/producer/partners')->assertNotFound();
        $this->patch("/producer/partners/{$company->id}/status", ['manufacturer_status' => 'authorized_partner'])->assertNotFound();
        $this->get(route('admin.companies.show', $company))->assertForbidden();
        $this->assertSame('none', $company->fresh()->manufacturer_status);
    }

    public function test_import_reads_excel_files_and_reports_problem_lines(): void
    {
        $product = $this->makeProduct();
        $other = $product->replicate()->fill(['slug' => 'other-model', 'model_number' => 'XP-OTHER']);
        $other->save();
        ProductSerial::create(['product_id' => $other->id, 'serial_number' => 'TAKEN1', 'status' => 'sold']);

        $result = app(SerialImport::class)->run($product, "\xEF\xBB\xBFSerial number;Box\r\n\"sn-001\";1\r\n123456789;1\r\nTAKEN1;2\r\n8.6E+14;2\r\n<b>;3\r\n");

        $this->assertSame(2, $result['created']);
        $this->assertSame(['TAKEN1'], $result['other']);
        $this->assertSame(['8.6E+14', '<b>'], $result['invalid']);
        $this->assertSame($other->id, ProductSerial::firstWhere('serial_number', 'TAKEN1')->product_id);

        $this->actingAs($this->makeProducer())->get(route('producer.serials.index', ['q' => 'sn-001']))
            ->assertOk()->assertSee('SN-001')->assertDontSee('TAKEN1');
    }
}
