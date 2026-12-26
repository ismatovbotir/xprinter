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

    public function test_driver_links_open_the_official_page_in_a_new_tab(): void
    {
        $product = $this->makeProduct(['model_number' => 'XP-S300N / XP-S200N']);
        $link = 'href="https://www.xprintertech.com/download-list.html?name=XP-S300N" target="_blank" rel="noopener"';

        $this->get(route('products.show', ['category' => 'receipt', 'slug' => $product->slug]))->assertOk()
            ->assertSee($link, false)->assertSee('data-datasheet=', false);
        $this->get(route('support.drivers.show', $product->slug))->assertOk()->assertSee($link, false);
        $this->get(route('support.drivers.index'))->assertOk()->assertSee('https://www.xprintertech.com/download.html', false);
        $this->get(route('support.index'))->assertOk()->assertSee('href="https://www.xprintertech.com/download.html"', false);
    }
}
