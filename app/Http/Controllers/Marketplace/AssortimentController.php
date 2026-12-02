<?php

namespace App\Http\Controllers\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CompanyProduct;
use App\Models\CompanyProductParameterValue;
use App\Models\Price;
use App\Models\Product;
use App\Services\Pricing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssortimentController extends Controller
{
    /** Staff (`user` role) need the manage_prices permission; owners always have it. */
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            abort_unless($request->user()?->hasPermission('manage_prices'), 403);

            return $next($request);
        });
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
            'products' => fn($q) => $q->whereNotIn('id', $addedIds)->with('translation'),
            'parameters.translations',
            'parameters.values.translations',
        ])->get()->filter(fn($c) => $c->products->isNotEmpty());

        return view('marketplace.assortiment.create', compact('company', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id'        => ['required', 'exists:products,id'],
            'price_retail'      => ['required', 'integer', 'min:1'],
            'price_wholesale'   => ['required', 'integer', 'min:1'],
            'currency'          => ['required', 'in:uzs,usd'],
            'is_available'      => ['nullable', 'boolean'],
            'quantity'          => ['nullable', 'integer', 'min:0'],
            'variant_values'    => ['nullable', 'array'],
            'variant_values.*'  => ['nullable', 'integer', 'exists:parameter_values,id'],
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
            return back()->with('error', 'Bu mahsulot allaqachon assortimentda mavjud.');
        }

        $product = Product::with('category.parameters')->findOrFail($data['product_id']);
        $variantParams = $product->category->parameters->filter(fn($p) => $p->pivot->is_variant);

        foreach ($variantParams as $param) {
            if (empty($data['variant_values'][$param->id])) {
                return back()->withErrors([
                    "variant_values.{$param->id}" => 'Qiymatni tanlang',
                ])->withInput();
            }
        }

        if ($error = $this->floorError($product, $data, $company->vat_status)) {
            return back()->withErrors(['price_retail' => $error])->withInput();
        }

        $cp = CompanyProduct::create([
            'company_id'   => $company->id,
            'product_id'   => $data['product_id'],
            'is_available' => $data['is_available'] ?? true,
            'quantity'     => $data['quantity'] ?? null,
        ]);

        Price::create(['company_product_id' => $cp->id, 'type' => 'retail',    'value' => $data['price_retail'],    'currency' => $data['currency']]);
        Price::create(['company_product_id' => $cp->id, 'type' => 'wholesale', 'value' => $data['price_wholesale'], 'currency' => $data['currency']]);

        foreach ($variantParams as $param) {
            CompanyProductParameterValue::create([
                'company_product_id' => $cp->id,
                'parameter_id'       => $param->id,
                'parameter_value_id' => $data['variant_values'][$param->id],
            ]);
        }

        if (!$company->trial_started_at) {
            $company->startTrial();
            activity('subscription')->causedBy($request->user())->performedOn($company)
                ->withProperties(['ip' => $request->ip(), 'trial_days' => config('subscription.trial_days'), 'monthly_price' => config('subscription.monthly_price')])
                ->log('trial started: terms accepted with first product');

            return redirect()->route('marketplace.assortiment.index')
                ->with('success', __('subscription.trial_started', ['date' => $company->trialEndsAt()->format('d.m.Y')]));
        }

        return redirect()->route('marketplace.assortiment.index')
            ->with('success', 'Mahsulot assortimentga qo\'shildi.');
    }

    public function edit(CompanyProduct $companyProduct): View
    {
        $this->authorizeItem($companyProduct);
        $companyProduct->load([
            'product.translation',
            'product.category.parameters.translations',
            'product.category.parameters.values.translations',
            'prices',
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
            'variant_values.*'  => ['nullable', 'integer', 'exists:parameter_values,id'],
        ]);

        $companyProduct->loadMissing('product.category.parameters');
        $variantParams = $companyProduct->product->category->parameters->filter(fn($p) => $p->pivot->is_variant);

        foreach ($variantParams as $param) {
            if (empty($data['variant_values'][$param->id])) {
                return back()->withErrors([
                    "variant_values.{$param->id}" => 'Qiymatni tanlang',
                ])->withInput();
            }
        }

        if ($error = $this->floorError($companyProduct->product, $data, $this->company()->vat_status)) {
            return back()->withErrors(['price_retail' => $error])->withInput();
        }

        $companyProduct->update([
            'is_available' => $data['is_available'] ?? false,
            'quantity'     => $data['quantity'] ?? null,
        ]);

        $companyProduct->prices()->updateOrCreate(['type' => 'retail'],    ['value' => $data['price_retail'],    'currency' => $data['currency']]);
        $companyProduct->prices()->updateOrCreate(['type' => 'wholesale'], ['value' => $data['price_wholesale'], 'currency' => $data['currency']]);

        foreach ($variantParams as $param) {
            CompanyProductParameterValue::updateOrCreate(
                ['company_product_id' => $companyProduct->id, 'parameter_id' => $param->id],
                ['parameter_value_id' => $data['variant_values'][$param->id]]
            );
        }

        return redirect()->route('marketplace.assortiment.index')
            ->with('success', 'Narxlar yangilandi.');
    }

    public function destroy(CompanyProduct $companyProduct): RedirectResponse
    {
        $this->authorizeItem($companyProduct);
        $companyProduct->prices()->delete();
        $companyProduct->variantValues()->delete();
        $companyProduct->delete();

        return back()->with('success', 'Mahsulot assortimentdan olib tashlandi.');
    }

    /** Partnership rule: the buyer-facing retail price may not go below the model's floor. */
    private function floorError(Product $product, array $data, string $vatStatus): ?string
    {
        if (!Pricing::violatesFloor($product, (int) $data['price_retail'], $data['currency'], $vatStatus)) {
            return null;
        }

        $min      = Pricing::minimumAllowed($product, $data['currency'], $vatStatus);
        $currency = $data['currency'] === 'usd' ? 'USD' : "so'm";

        return "Chakana narx minimal narxdan past. Hamkorlik shartlariga ko'ra kamida "
            . Pricing::format($min) . " {$currency} kiriting"
            . ($vatStatus === 'payer' ? ' (QQSsiz; xaridor QQS bilan ' . Pricing::format($product->min_price) . " so'm ko'radi)." : '.');
    }

    private function authorizeItem(CompanyProduct $cp): void
    {
        if ($cp->company_id !== $this->company()->id) {
            abort(403);
        }
    }
}
