<?php

namespace Tests\Feature;

use App\Livewire\LeadForm;
use App\Models\Lead;
use App\Models\Parameter;
use App\Services\Pricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

/** One model in several versions: each interface has its own price and stock, colors are only a comma list. */
class ProductVersionsTest extends TestCase
{
    use MakesCompanies, RefreshDatabase;

    private function parameter($product, string $name, array $values, bool $tag): Parameter
    {
        $parameter = Parameter::create(['type' => 'string', 'is_tag' => $tag]);
        $parameter->translations()->create(['lang' => 'uz', 'name' => $name]);
        foreach ($values as $value) {
            $parameter->values()->create()->translations()->create(['lang' => 'uz', 'name' => $value]);
        }
        $product->category->parameters()->attach($parameter->id, ['sort_order' => 0, 'is_variant' => true]);

        return $parameter->load('values');
    }

    public function test_company_sells_versions_with_their_own_price_and_stock(): void
    {
        $owner = $this->makeOwnerWithCompany();
        $owner->company->startTrial();
        $product = $this->makeProduct();
        $interface = $this->parameter($product, 'Interfeys', ['USB', 'USB + LAN', 'Wi-Fi'], false);
        $color = $this->parameter($product, 'Rang', ['Oq', 'Qora'], true);
        [$usb, $lan, $wifi] = $interface->values->pluck('id')->all();
        $url = route('products.show', [$product->category->slug, $product->slug]);
        $form = fn (int $value, int $price, int $stock) => [
            'product_id' => $product->id, 'price_retail' => $price, 'price_wholesale' => $price, 'currency' => 'uzs', 'is_available' => 1, 'quantity' => $stock,
            'variant_values' => [$interface->id => $value, $color->id => $color->values->pluck('id')->all()],
        ];
        $this->actingAs($owner);

        $again = route('marketplace.assortiment.create', ['product' => $product->id]);
        $this->post(route('marketplace.assortiment.store'), $form($lan, 550000, 4) + ['again' => 'version'])->assertRedirect($again);
        $this->get($again)->assertOk()->assertSee('data-name="'.$product->model_number.'"', false)->assertSee("const taken = [{$lan}]", false);
        $this->post(route('marketplace.assortiment.store'), $form($usb, 480000, 9))->assertSessionHasNoErrors();
        // The same interface again, with or without other colors, is not a new version.
        $this->post(route('marketplace.assortiment.store'), $form($usb, 1, 1))->assertSessionHasErrors("variant_values.{$interface->id}");
        $this->assertSame(2, $owner->company->companyProducts()->count());

        $items = $owner->company->companyProducts()->get();
        $this->put(route('marketplace.assortiment.update', $items[0]), $form($usb, 550000, 4))->assertSessionHasErrors("variant_values.{$interface->id}");
        $this->put(route('marketplace.assortiment.update', $items[0]), $form($lan, 560000, 4))->assertSessionHasNoErrors();
        $this->get(route('marketplace.assortiment.index'))->assertOk()->assertSee($again, false);

        // Buyers: one dealer, the cheapest version first, colors in one line.
        $html = $this->get($url)->assertOk()->assertSee('(1)')
            ->assertSeeInOrder(['Interfeys: USB', 'Rang: Oq, Qora', '480 000', 'Interfeys: USB + LAN', '560 000'])->getContent();
        $this->assertSame(1, substr_count($html, 'class="offers-dealer"'));
        $this->assertStringContainsString('rowspan="2"', $html);
        $this->assertSame(['from' => 480000, 'dealers' => 1], Pricing::summaries([$product->id])[$product->id]);
        $this->get(route('partners.index'))->assertOk()->assertSee(__('partners.models_count', ['count' => 1], 'uz'));
        $this->get(route('partners.show', $owner->company->slug))->assertOk();
    }

    public function test_request_names_the_chosen_version_of_the_chosen_dealer(): void
    {
        $product = $this->makeProduct();
        $interface = $this->parameter($product, 'Interfeys', ['USB', 'USB + LAN'], false);
        $company = $this->makeCompany(['trial_started_at' => now()]);
        $other = $this->makeCompany(['trial_started_at' => now()]);
        $item = $company->companyProducts()->create(['product_id' => $product->id, 'is_available' => true]);
        $item->variantValues()->create(['parameter_id' => $interface->id, 'parameter_value_id' => $interface->values[1]->id]);

        $send = fn ($component) => $component->set('name', 'Ali Valiyev')->set('phone', '+998901234567')->call('submit')->assertHasNoErrors();
        $open = fn () => Livewire::test(LeadForm::class, ['productId' => $product->id, 'dealers' => [$company->id => 'A', $other->id => 'B']]);

        $send($open()->dispatch('lead-dealer', id: $company->id, listing: $item->id)->assertSee('USB + LAN'));
        $this->assertSame($product->model_number.' · USB + LAN', Lead::latest('id')->first()->subject());

        // Another dealer chosen in the list, or a listing of someone else: no version.
        $send($open()->dispatch('lead-dealer', id: $company->id, listing: $item->id)->set('target', $other->id));
        $this->assertNull(Lead::latest('id')->first()->version);
        $send($open()->dispatch('lead-dealer', id: $other->id, listing: $item->id));
        $this->assertNull(Lead::latest('id')->first()->version);
    }
}
