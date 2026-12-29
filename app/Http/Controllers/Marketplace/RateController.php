<?php

namespace App\Http\Controllers\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Rate;
use App\Services\Ai\SalesAssistant;
use App\Services\Pricing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** The company's own USD rate, rounding and correction (owner only). */
class RateController extends Controller
{
    public function edit(Request $request): View
    {
        $company = $request->user()->company;

        return view('marketplace.rate.edit', ['company' => $company, 'rate' => $company->rate, 'globalRate' => Pricing::usdRate()]);
    }

    /**
     * What the entered rate would do to the company's dollar items, for the confirmation window.
     * With "remove" it shows the way back to the platform rate. Nothing is saved.
     */
    public function preview(Request $request): JsonResponse
    {
        $company = $request->user()->company;
        $new = $request->boolean('remove') ? null : $this->validatedRate($request);

        $items = $company->companyProducts()->pricedInUsd()
            ->with(['product.translation', 'company.rate', 'unitPrices.unit', 'prices' => fn ($q) => $q->where('type', 'retail')])
            ->get()
            ->flatMap(fn ($item) => [[
                'name' => $item->product->translation?->name ?? $item->product->model_number,
                'model' => $item->product->model_number,
                'usd' => $item->prices->first()->value,
                'old' => $item->showcase_price,
                'new' => Pricing::publicPrice($item->prices->first()->value, 'usd', $company->vat_status, $new),
            ], ...Pricing::unitOffers($item)->map(fn ($pack) => [
                'name' => $item->product->translation?->name ?? $item->product->model_number,
                'model' => $item->product->model_number.' · '.$pack['unit']->label(),
                'usd' => $pack['value'],
                'old' => $pack['price'],
                'new' => Pricing::publicPrice($pack['value'], 'usd', $company->vat_status, $new),
            ])->all()]);

        return response()->json(['items' => $items]);
    }

    /**
     * Saving always starts a new period, so pressing "Save" also confirms an unchanged rate.
     * The showcase prices follow through Rate's model events.
     */
    public function update(Request $request): RedirectResponse
    {
        $new = $this->validatedRate($request);

        Rate::updateOrCreate(['company_id' => $request->user()->company_id], $new->only('rate', 'round_to', 'correction', 'expires_at') + [
            'user_id' => $request->user()->id,
            'expired_notified_at' => null,
        ]);
        SalesAssistant::forgetCache();

        return redirect()->route('marketplace.rate.edit')->with('success', __('rate.saved', ['days' => Rate::VALID_DAYS]));
    }

    /** Back to the platform rate. */
    public function destroy(Request $request): RedirectResponse
    {
        $request->user()->company->rate?->delete();
        SalesAssistant::forgetCache();

        return redirect()->route('marketplace.rate.edit')->with('success', __('rate.removed'));
    }

    /** The entered rate as an unsaved model; throws a validation error if it breaks a rule. */
    private function validatedRate(Request $request): Rate
    {
        // People type "12 850".
        $request->merge(array_map(
            fn ($v) => is_string($v) ? preg_replace('/\s+/u', '', $v) : $v,
            $request->only('rate', 'correction'),
        ));

        $data = $request->validate([
            'rate' => ['required', 'integer', 'min:1000', 'max:1000000'],
            'round_to' => ['required', 'integer', Rule::in(Rate::ROUND_TO)],
            'correction' => ['nullable', 'integer'],
        ], attributes: ['rate' => __('rate.own'), 'round_to' => __('rate.round_to'), 'correction' => __('rate.correction')]);

        $data = array_map('intval', $data + ['correction' => 0]);

        if (abs($data['correction']) >= $data['round_to']) {
            throw ValidationException::withMessages(['correction' => __('rate.correction_too_big', ['step' => Pricing::format($data['round_to'])])]);
        }

        $new = new Rate($data + ['expires_at' => now()->addDays(Rate::VALID_DAYS)]);

        if ($below = $this->belowFloor($request->user()->company, $new)) {
            throw ValidationException::withMessages(['rate' => __('rate.below_floor', ['models' => implode(', ', $below)])]);
        }

        return $new;
    }

    /**
     * Models this rate would push below the platform minimum. Prices that were already
     * too low don't block a rate that leaves them the same or raises them.
     *
     * @return string[]
     */
    private function belowFloor(Company $company, Rate $new): array
    {
        return $company->companyProducts()
            ->whereHas('product', fn ($q) => $q->whereNotNull('min_price'))
            ->with(['product', 'company.rate', 'unitPrices.unit', 'prices' => fn ($q) => $q->where('type', 'retail')->where('currency', 'usd')])
            ->get()
            ->filter(function ($item) use ($company, $new) {
                if (! $value = $item->prices->first()?->value) {
                    return false;
                }

                return Pricing::unitOffers($item)
                    ->map(fn ($pack) => [$pack['value'], $pack['price'], $item->product->min_price * $pack['unit']->quantity])
                    ->push([$value, $item->showcase_price, $item->product->min_price])
                    ->contains(function ($row) use ($company, $new) {
                        [$usd, $before, $floor] = $row;
                        $after = Pricing::publicPrice($usd, 'usd', $company->vat_status, $new);

                        return $after < $floor && ($before === null || $after < $before);
                    });
            })
            ->map(fn ($item) => $item->product->model_number)
            ->values()
            ->all();
    }
}
