<?php

namespace Tests\Feature;

use App\Models\CompanyProduct;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesCompanies;
use Tests\TestCase;

class AssortimentTest extends TestCase
{
    use RefreshDatabase, MakesCompanies;

    public function test_owner_adds_product_with_retail_and_partner_prices(): void
    {
        $owner   = $this->makeOwnerWithCompany();
        $product = $this->makeProduct();

        $this->actingAs($owner)->post(route('marketplace.assortiment.store'), [
            'subscription_accepted' => 1,   // first product: dealer accepts the subscription terms
            'product_id'      => $product->id,
            'price_retail'    => 1250000,
            'price_wholesale' => 1100000,
            'currency'        => 'uzs',
            'is_available'    => 1,
            'quantity'        => 12,
        ])->assertRedirect(route('marketplace.assortiment.index'));

        $cp = CompanyProduct::where('company_id', $owner->company_id)->where('product_id', $product->id)->firstOrFail();
        $this->assertTrue($cp->is_available);
        $this->assertSame(12, $cp->quantity);
        $this->assertSame(1250000, $cp->retailPrice()->value);
        $this->assertSame(1100000, $cp->wholesalePrice()->value);

        $this->assertDatabaseHas('activity_log', ['log_name' => 'prices', 'event' => 'created', 'causer_id' => $owner->id]);
    }

    public function test_both_prices_are_required(): void
    {
        $owner   = $this->makeOwnerWithCompany();
        $product = $this->makeProduct();

        $this->actingAs($owner)->post(route('marketplace.assortiment.store'), [
            'subscription_accepted' => 1,   // first product: dealer accepts the subscription terms
            'product_id'   => $product->id,
            'price_retail' => 1250000,
            'currency'     => 'uzs',
        ])->assertSessionHasErrors('price_wholesale');
    }

    public function test_same_product_cannot_be_added_twice(): void
    {
        $owner   = $this->makeOwnerWithCompany();
        $product = $this->makeProduct();
        CompanyProduct::create(['company_id' => $owner->company_id, 'product_id' => $product->id]);

        $this->actingAs($owner)->post(route('marketplace.assortiment.store'), [
            'subscription_accepted' => 1,   // first product: dealer accepts the subscription terms
            'product_id'      => $product->id,
            'price_retail'    => 1,
            'price_wholesale' => 1,
            'currency'        => 'uzs',
        ])->assertSessionHas('error');

        $this->assertSame(1, CompanyProduct::where('company_id', $owner->company_id)->count());
    }

    public function test_update_changes_prices_and_is_audited(): void
    {
        $owner   = $this->makeOwnerWithCompany();
        $product = $this->makeProduct();
        $cp      = CompanyProduct::create(['company_id' => $owner->company_id, 'product_id' => $product->id]);
        $cp->prices()->create(['type' => 'retail', 'value' => 100, 'currency' => 'uzs']);
        $cp->prices()->create(['type' => 'wholesale', 'value' => 90, 'currency' => 'uzs']);

        $this->actingAs($owner)->put(route('marketplace.assortiment.update', $cp), [
            'price_retail'    => 200,
            'price_wholesale' => 180,
            'currency'        => 'uzs',
            'is_available'    => 0,
        ])->assertRedirect(route('marketplace.assortiment.index'));

        $this->assertSame(200, $cp->retailPrice()->value);
        $this->assertSame(180, $cp->wholesalePrice()->value);
        $this->assertFalse($cp->fresh()->is_available);
        $this->assertDatabaseHas('activity_log', ['log_name' => 'prices', 'event' => 'updated']);
    }

    public function test_other_company_cannot_touch_my_items(): void
    {
        $mine    = $this->makeOwnerWithCompany();
        $other   = $this->makeOwnerWithCompany();
        $product = $this->makeProduct();
        $cp      = CompanyProduct::create(['company_id' => $mine->company_id, 'product_id' => $product->id]);

        $this->actingAs($other)->get(route('marketplace.assortiment.edit', $cp))->assertForbidden();
        $this->actingAs($other)->delete(route('marketplace.assortiment.destroy', $cp))->assertForbidden();

        $this->assertDatabaseHas('company_products', ['id' => $cp->id]);
    }

    public function test_add_form_has_steps_and_returns_to_the_same_category(): void
    {
        $owner = $this->makeOwnerWithCompany(['trial_started_at' => now()]);
        $product = $this->makeProduct();
        $other = $this->makeProduct();

        $this->actingAs($owner)->get(route('marketplace.assortiment.create'))->assertOk()
            ->assertSee('data-step-tab="3"', false)->assertSee('data-category="'.$product->category_id.'"', false);

        $this->post(route('marketplace.assortiment.store'), [
            'product_id' => $product->id, 'price_retail' => 100, 'price_wholesale' => 90, 'currency' => 'uzs', 'is_available' => '0', 'again' => '1',
        ])->assertRedirect(route('marketplace.assortiment.create', ['category' => $product->category_id]));

        // "In stock" off is saved as off; an added model leaves the list.
        $this->assertFalse($owner->company->companyProducts()->sole()->is_available);
        $this->get(route('marketplace.assortiment.create'))->assertSee($other->model_number)->assertDontSee('data-name="'.$product->model_number.'"', false);
    }

    public function test_quote_shows_the_price_buyers_will_see(): void
    {
        $owner = $this->makeOwnerWithCompany(['vat_status' => 'payer']);
        $url = fn (array $q) => route('marketplace.assortiment.quote', $q);

        $this->assertStringStartsWith('1 120 000', $this->actingAs($owner)->getJson($url(['value' => 1000000, 'currency' => 'uzs']))->assertOk()->json('price'));
        $this->getJson($url(['value' => 0, 'currency' => 'uzs']))->assertUnprocessable();
        $this->actingAs($this->makeUser('user', $owner->company, ['permissions' => []]))->getJson($url(['value' => 1, 'currency' => 'uzs']))->assertForbidden();
    }
}
