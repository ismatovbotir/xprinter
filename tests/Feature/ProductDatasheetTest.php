<?php

namespace Tests\Feature;

use App\Models\Parameter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

/** JSON behind the browser-built PDF, and links to the manufacturer's drivers. */
class ProductDatasheetTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    public function test_datasheet_groups_translates_and_cleans_specs(): void
    {
        $product = $this->makeProduct(['model_number' => 'XP-S300N / XP-S200N', 'slug' => 'xp-s300n', 'specs' => [
            'Print width' => '72mm', 'NV Flash' => '256 KB / 256 KB / 256 KB', 'Printer Warranty' => '1 year',
            'Work environment' => '0～45℃', 'Rare thing' => 'x', 'SDK' => 'iOS、Android、',
        ]]);
        $product->translations()->createMany([
            ['lang' => 'ru', 'name' => 'Принтер', 'description' => 'Описание'],
            ['lang' => 'en', 'name' => 'Printer', 'description' => "• Printing\n• Power"],
        ]);
        $cutter = Parameter::create(['type' => 'boolean']);
        $cutter->translations()->createMany([['lang' => 'ru', 'name' => 'Автообрезчик'], ['lang' => 'en', 'name' => 'Auto-cutter']]);
        $yes = $cutter->values()->create([]);
        $yes->translations()->createMany([['lang' => 'ru', 'name' => 'Да'], ['lang' => 'en', 'name' => 'Yes']]);
        $product->parameterValues()->attach($yes->id);
        $url = route('products.datasheet', ['category' => 'receipt', 'slug' => 'xp-s300n']);

        $ru = $this->withSession(['lang' => 'ru'])->getJson($url)->assertOk()->json();
        $this->assertSame('XP-S300N-XP-S200N-ru.pdf', $ru['filename']);
        $this->assertSame(['Автообрезчик'], $ru['features']);
        $this->assertSame([
            ['title' => 'Печать', 'rows' => [['Ширина печати', '72mm'], ['NV Flash', '256 KB'], ['Rare thing', 'x']]],
            ['title' => 'Условия эксплуатации', 'rows' => [['Условия работы', '0~45°C']]],
            ['title' => 'Программное обеспечение', 'rows' => [['SDK', 'iOS, Android']]],
        ], $ru['sections']);
        $this->assertSame(strlen($ru['qr'][0]), count($ru['qr']));

        $en = $this->withSession(['lang' => 'en'])->getJson($url)->json();
        $this->assertSame('', $en['description']);
        $this->assertSame('Print width', $en['sections'][0]['rows'][0][0]);
    }

    public function test_product_page_has_tabs_and_never_sends_buyers_to_the_factory_site(): void
    {
        $product = $this->makeProduct(['specs' => ['Print speed' => '250 mm/s', 'Printer Warranty' => '1 Year']]);
        $url = route('products.show', ['category' => 'receipt', 'slug' => $product->slug]);

        $this->get($url)->assertOk()->assertSee('data-datasheet=', false)
            ->assertSeeInOrder(['href="#lead"', 'id="tab-offers"', 'id="tab-specs"', 'id="tab-files"', '250 mm/s', __('front.files_empty', [], 'uz')], false)
            ->assertDontSee('Printer Warranty')->assertDontSee(__('product.ask_price'));

        foreach ([$url, route('support.drivers.show', $product->slug), route('support.drivers.index'), route('support.index')] as $page) {
            $this->get($page)->assertOk()->assertDontSee('href="https://www.xprintertech.com', false);
        }

        $company = $this->makeOwnerWithCompany()->company;
        $city = $this->makeCity();
        $city->translations()->firstOrCreate(['lang' => 'uz'], ['name' => 'Chirchiq']);
        $company->addresses()->create(['name' => 'Ofis', 'city_id' => $city->id]);
        $company->companyProducts()->create(['product_id' => $product->id, 'is_available' => true]);
        $this->get($url)->assertOk()->assertSeeInOrder(['href="#offers"', 'id="offers"', __('front.territory', [], 'uz'), $company->displayName(), $company->fresh()->cityLabels()[0]], false);
    }
}
