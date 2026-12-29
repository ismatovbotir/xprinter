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
            ->assertSeeInOrder(['href="#lead"', 'lang=ru', 'id="tab-offers"', 'id="tab-specs"', 'id="tab-files"', 'Chop etish', '250 mm/s', __('front.files_empty', [], 'uz')], false)
            ->assertDontSee('Printer Warranty')->assertDontSee(__('product.ask_price'));

        foreach ([$url, route('support.drivers.show', $product->slug), route('support.drivers.index'), route('support.index')] as $page) {
            $this->get($page)->assertOk()->assertDontSee('href="https://www.xprintertech.com', false);
        }

        $company = $this->makeOwnerWithCompany()->company;
        $city = $this->makeCity();
        $city->translations()->firstOrCreate(['lang' => 'uz'], ['name' => 'Chirchiq']);
        $company->addresses()->create(['name' => 'Ofis', 'city_id' => $city->id]);
        $company->companyProducts()->create(['product_id' => $product->id, 'is_available' => true]);
        $this->get($url)->assertOk()->assertSeeInOrder(['href="#offers"', 'id="offers"', __('front.col_location', [], 'uz'), $company->displayName(), $company->fresh()->cityLabels()[0], 'href="#lead"', '<dialog id="lead"'], false)->assertDontSee('href="tel:'.preg_replace('/[^\d+]/', '', (string) $company->phone), false);
    }

    public function test_admin_prepares_leaflet_texts_and_the_pdf_uses_them_in_the_chosen_language(): void
    {
        $product = $this->makeProduct(['specs' => ['Print width' => '72mm']]);
        $product->translations()->updateOrCreate(['lang' => 'ru'], ['name' => 'Принтер', 'description' => 'Описание']);
        $form = route('admin.products.leaflet.edit', $product);
        $pdf = fn (string $lang) => $this->getJson(route('products.datasheet', ['category' => 'receipt', 'slug' => $product->slug, 'lang' => $lang]))->assertOk()->json();

        $this->actingAs($this->makeOwnerWithCompany())->get($form)->assertForbidden();
        $this->actingAs($this->makeAdmin())->get($form)->assertOk()->assertSee("# Печать\nШирина печати: 72mm", false)->assertSee('Описание');

        // Russian features are written by hand; the untouched fields keep following the product card.
        $data = ['description_ru' => 'Описание', 'features_ru' => "Быстрая печать\r\n\r\nАвтообрезчик", 'specs_ru' => "# Печать\r\nШирина печати: 72mm",
            'specs_en' => "Interface: USB: type B\n# Power\nInput: 24 V"];
        $this->put(route('admin.products.leaflet.update', $product), $data)->assertSessionHasNoErrors()->assertRedirect($form);
        $this->assertSame(['en', 'ru'], $product->leaflets()->orderBy('lang')->pluck('lang')->all());
        $product->translations()->where('lang', 'ru')->update(['description' => 'Новое описание']);

        $ru = $pdf('ru');
        $this->assertSame(['Быстрая печать', 'Автообрезчик'], $ru['features']);
        $this->assertSame('Новое описание', $ru['description']);
        $this->assertStringEndsWith('-ru.pdf', $ru['filename']);
        $this->assertSame(__('datasheet.scan', [], 'ru'), $ru['labels']['scan']);
        $this->assertSame([['title' => '', 'rows' => [['Interface', 'USB: type B']]], ['title' => 'Power', 'rows' => [['Input', '24 V']]]], $pdf('en')['sections']);

        // Cleared fields go back to the product card.
        $this->put(route('admin.products.leaflet.update', $product), [])->assertSessionHasNoErrors();
        $this->assertSame(0, $product->leaflets()->count());
        $this->put(route('admin.products.leaflet.update', $product), ['features_uz' => str_repeat('a', 1001)])->assertSessionHasErrors('features_uz');
        $this->get(route('admin.products.index'))->assertOk()->assertSee($form);
    }
}
