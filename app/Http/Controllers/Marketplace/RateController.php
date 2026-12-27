<?php

namespace App\Http\Controllers\Marketplace;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Rate;
use App\Services\Ai\SalesAssistant;
use App\Services\Pricing;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** The company's own USD rate, rounding and correction (owner only). */
class RateController extends Controller
{
    public function edit(Request $request): View
    {
        $company = $request->user()->company;

        return view('marketplace.rate.edit', ['company' => $company, 'rate' => $company->rate, 'globalRate' => Pricing::usdRate()]);
    }

    /** Saving always starts a new period, so pressing "Save" also confirms an unchanged rate. */
    public function update(Request $request): RedirectResponse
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
            return back()->withErrors(['correction' => __('rate.correction_too_big', ['step' => Pricing::format($data['round_to'])])])->withInput();
        }

        $company = $request->user()->company;
        $new = new Rate($data + ['expires_at' => now()->addDays(Rate::VALID_DAYS)]);

        if ($below = $this->belowFloor($company, $new)) {
            return back()->withErrors(['rate' => __('rate.below_floor', ['models' => implode(', ', $below)])])->withInput();
        }

        Rate::updateOrCreate(['company_id' => $company->id], $data + [
            'user_id' => $request->user()->id,
            'expires_at' => $new->expires_at,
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
            ->with(['product', 'prices' => fn ($q) => $q->where('type', 'retail')->where('currency', 'usd')])
            ->get()
            ->filter(function ($item) use ($company, $new) {
                if (! $value = $item->prices->first()?->value) {
                    return false;
                }
                $before = Pricing::publicPrice($value, 'usd', $company->vat_status, $company->rate);
                $after = Pricing::publicPrice($value, 'usd', $company->vat_status, $new);

                return $after < $item->product->min_price && ($before === null || $after < $before);
            })
            ->map(fn ($item) => $item->product->model_number)
            ->values()
            ->all();
    }
}
