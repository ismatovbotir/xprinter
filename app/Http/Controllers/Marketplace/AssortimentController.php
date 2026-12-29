<?php

namespace App\Http\Controllers\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Company;
use App\Models\CompanyProduct;
use App\Models\Price;
use App\Models\Product;
use App\Services\Pricing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssortimentController extends Controller
{
    private const UNIT_RULES = [
        'unit_prices' => ['nullable', 'array'],
        'unit_prices.*.retail' => ['nullable', 'required_with:unit_prices.*.wholesale', 'integer', 'min:1', 'max:100000000000'],
        'unit_prices.*.wholesale' => ['nullable', 'integer', 'min:1', 'max:100000000000'],
    ];

    /** Staff (`user` role) need the manage_prices permission; owners always have it. */
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless($request->user()?->hasPermission('manage_prices'), 403);

            return $next($request);
        });
    }

    /** Live "buyers will see" price for the form: the same calculation as the public site. */
    public function quote(Request $request): \Illuminate\Http\JsonResponse
    {
        $data = $request->validate([
            'value' => ['required', 'integer', 'min:1', 'max:100000000000'],
            'currency' => ['required', 'in:uzs,usd'],
        ]);
        $company = $this->company();
        $price = Pricing::publicPrice((int) $data['value'], $data['currency'], $company->vat_status, $company->rate);

        return response()->json(['price' => $price === null ? null : Pricing::format($price).' '.__('cabinet.som')]);
    }

    private function company()
    {
        return auth()->user()->company;
    }

    public function index(): View
    {
        $company = $this->company();
        $items = $company->companyProducts()
            ->with([
                'product.translation',
                'product.category.translations',
                'prices',
                'unitPrices.unit',
                'variantValues.parameter.translations',
                'variantValues.parameterValue.translations',
            ])
            ->latest()
            ->get();

        return view('marketplace.assortiment.index', compact('company', 'items'));
    }

    public function create(): View
    {
        $company = $this->company();
        $addedIds = $company->companyProducts()->pluck('product_id')->toArray();

        $categories = Category::orderBy('sort_order')->with([
            'translations',
            'parent.translations',
            'products' => fn($q) => $q->published()->whereNotIn('id', $addedIds)->with('translation', 'units', 'parameterValues:id'),
            'parameters.translations',
            'parameters.values.translations',
        ])->get()->filter(fn($c) => $c->products->isNotEmpty());

        return view('marketplace.assortiment.create', compact('company', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id'        => ['required', \Illuminate\Validation\Rule::exists('products', 'id')->where('is_published', true)],
            'price_retail'      => ['required', 'integer', 'min:1'],
            'price_wholesale'   => ['required', 'integer', 'min:1'],
            'currency'          => ['required', 'in:uzs,usd'],
            'is_available'      => ['nullable', 'boolean'],
            'quantity'          => ['nullable', 'integer', 'min:0'],
            'variant_values'    => ['nullable', 'array'],
            ...self::UNIT_RULES,
        ]);

        $company = $this->company();

        // The first product starts the subscription trial — the dealer must accept its terms (modal on the form).
        // Starting the paid-subscription trial is the owner's decision, not an employee's.
        if (!$company->trial_started_at && !auth()->user()->isOwner()) {
            return back()->withErrors(['subscription_accepted' => __('subscription.owner_only')])->withInput();
        }

        if (!$company->trial_started_at && !$request->boolean('subscription_accepted')) {
            return back()->withErrors(['subscription_accepted' => __('subscription.must_accept')])->withInput();
        }

        if ($company->companyProducts()->where('product_id', $data['product_id'])->exists()) {
            return back()->with('error', __('cabinet.product_exists'));
        }

        $product = Product::with('category.parameters')->findOrFail($data['product_id']);
        $variantParams = $product->category->parameters->filter(fn($p) => $p->pivot->is_variant);

        $chosen = $this->chosenValues($variantParams, $data['variant_values'] ?? []);
        if (is_string($chosen)) {
            return back()->withErrors([$chosen => __('cabinet.choose_value')])->withInput();
        }

        if ($error = $this->floorError($product, $data, $company)) {
            return back()->withErrors(['price_retail' => $error])->withInput();
        }
        if ($errors = $this->unitFloorErrors($product, $data, $company)) {
            return back()->withErrors($errors)->withInput();
        }

        $cp = CompanyProduct::create([
            'company_id'   => $company->id,
            'product_id'   => $data['product_id'],
            'is_available' => $data['is_available'] ?? true, // the form always sends 0 or 1
            'quantity'     => $data['quantity'] ?? null,
        ]);

        Price::create(['company_product_id' => $cp->id, 'type' => 'retail',    'value' => $data['price_retail'],    'currency' => $data['currency']]);
        Price::create(['company_product_id' => $cp->id, 'type' => 'wholesale', 'value' => $data['price_wholesale'], 'currency' => $data['currency']]);

        $cp->variantValues()->createMany($chosen);
        $this->saveUnitPrices($cp, $product, $data);

        if (!$company->trial_started_at) {
            $company->startTrial();
            activity('subscription')->causedBy($request->user())->performedOn($company)
                ->withProperties(['ip' => $request->ip(), 'trial_days' => config('subscription.trial_days'), 'monthly_price' => \App\Models\SiteSetting::current()->subscriptionPrice()])
                ->log('trial started: terms accepted with first product');

            return $this->afterAdding($request, $product)
                ->with('success', __('subscription.trial_started', ['date' => $company->trialEndsAt()->format('d.m.Y')]));
        }

        return $this->afterAdding($request, $product)
            ->with('success', __('cabinet.product_added'));
    }

    /** "Save and add another" goes back to the models of the same category. */
    private function afterAdding(Request $request, Product $product): RedirectResponse
    {
        return $request->boolean('again')
            ? redirect()->route('marketplace.assortiment.create', ['category' => $product->category_id])
            : redirect()->route('marketplace.assortiment.index');
    }

    public function edit(CompanyProduct $companyProduct): View
    {
        $this->authorizeItem($companyProduct);
        $companyProduct->load([
            'product.translation',
            'product.parameterValues:id',
            'product.category.parameters.translations',
            'product.category.parameters.values.translations',
            'product.units',
            'prices',
            'unitPrices',
            'variantValues',
        ]);

        return view('marketplace.assortiment.edit', compact('companyProduct'));
    }

    public function update(Request $request, CompanyProduct $companyProduct): RedirectResponse
    {
        $this->authorizeItem($companyProduct);

        $data = $request->validate([
            'price_retail'      => ['required', 'integer', 'min:1'],
            'price_wholesale'   => ['required', 'integer', 'min:1'],
            'currency'          => ['required', 'in:uzs,usd'],
            'is_available'      => ['nullable', 'boolean'],
            'quantity'          => ['nullable', 'integer', 'min:0'],
            'variant_values'    => ['nullable', 'array'],
            ...self::UNIT_RULES,
        ]);

        $companyProduct->loadMissing('product.category.parameters');
        $variantParams = $companyProduct->product->category->parameters->filter(fn($p) => $p->pivot->is_variant);

        $chosen = $this->chosenValues($variantParams, $data['variant_values'] ?? []);
        if (is_string($chosen)) {
            return back()->withErrors([$chosen => __('cabinet.choose_value')])->withInput();
        }

        if ($error = $this->floorError($companyProduct->product, $data, $this->company())) {
            return back()->withErrors(['price_retail' => $error])->withInput();
        }
        if ($errors = $this->unitFloorErrors($companyProduct->product, $data, $this->company())) {
            return back()->withErrors($errors)->withInput();
        }

        $companyProduct->update([
            'is_available' => $data['is_available'] ?? false,
            'quantity'     => $data['quantity'] ?? null,
        ]);

        $companyProduct->prices()->updateOrCreate(['type' => 'retail'],    ['value' => $data['price_retail'],    'currency' => $data['currency']]);
        $companyProduct->prices()->updateOrCreate(['type' => 'wholesale'], ['value' => $data['price_wholesale'], 'currency' => $data['currency']]);

        $companyProduct->variantValues()->whereIn('parameter_id', $variantParams->pluck('id'))->delete();
        $companyProduct->variantValues()->createMany($chosen);
        $this->saveUnitPrices($companyProduct, $companyProduct->product, $data);

        return redirect()->route('marketplace.assortiment.index')
            ->with('success', __('cabinet.prices_saved'));
    }

    public function destroy(CompanyProduct $companyProduct): RedirectResponse
    {
        $this->authorizeItem($companyProduct);
        $companyProduct->prices()->delete();
        $companyProduct->variantValues()->delete();
        $companyProduct->delete();

        return back()->with('success', __('cabinet.product_removed'));
    }

    /** Partnership rule: the buyer-facing retail price may not go below the model's floor. */
    private function floorError(Product $product, array $data, Company $company): ?string
    {
        $vatStatus = $company->vat_status;
        if (!Pricing::violatesFloor($product, (int) $data['price_retail'], $data['currency'], $vatStatus, $company->rate)) {
            return null;
        }

        $min      = Pricing::minimumAllowed($product, $data['currency'], $vatStatus, $company->rate);
        $currency = $data['currency'] === 'usd' ? 'USD' : __('cabinet.som');

        return __($vatStatus === 'payer' ? 'cabinet.floor_vat' : 'cabinet.floor', [
            'min' => Pricing::format($min), 'currency' => $currency, 'gross' => Pricing::format($product->min_price),
        ]);
    }

    /** @return array<string, string> form field => message, for packs cheaper than their pieces at the lowest price */
    private function unitFloorErrors(Product $product, array $data, Company $company): array
    {
        $errors = [];
        foreach ($product->units as $unit) {
            if (! $value = $data['unit_prices'][$unit->id]['retail'] ?? null) {
                continue;
            }
            $error = $this->floorError(Pricing::packOf($product, $unit->quantity), ['price_retail' => $value] + $data, $company);
            if ($error) {
                $errors["unit_prices.{$unit->id}.retail"] = $error;
            }
        }

        return $errors;
    }

    /** Only the units of this very product; an empty price removes the row. */
    private function saveUnitPrices(CompanyProduct $item, Product $product, array $data): void
    {
        foreach ($product->units as $unit) {
            $row = $data['unit_prices'][$unit->id] ?? [];
            empty($row['retail'])
                ? $item->unitPrices()->where('product_unit_id', $unit->id)->get()->each->delete()
                : $item->unitPrices()->updateOrCreate(['product_unit_id' => $unit->id], ['retail' => $row['retail'], 'wholesale' => $row['wholesale'] ?? null]);
        }
    }

    private function authorizeItem(CompanyProduct $cp): void
    {
        if ($cp->company_id !== $this->company()->id) {
            abort(403);
        }
    }

    /**
     * What the dealer picked: exactly one value per option, any number (or none) for a tag such as color.
     *
     * @return array<int, array{parameter_id: int, parameter_value_id: int}>|string rows to save, or the form field with a mistake
     */
    private function chosenValues($params, array $input): array|string
    {
        $rows = [];
        foreach ($params as $param) {
            $ids = collect($input[$param->id] ?? [])->flatten()->filter()->unique()->values();
            $valid = $param->values()->whereKey($ids->all())->pluck('id');

            if ($valid->count() !== $ids->count() || (! $param->is_tag && $ids->count() !== 1)) {
                return "variant_values.{$param->id}";
            }
            foreach ($valid as $id) {
                $rows[] = ['parameter_id' => $param->id, 'parameter_value_id' => $id];
            }
        }

        return $rows;
    }
}
