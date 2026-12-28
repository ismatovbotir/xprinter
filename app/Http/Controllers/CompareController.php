<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Services\DailyStats;
use App\Services\Pricing;
use App\Services\ProductCompare;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** /compare?m=xp-365b,xp-420b&g=label-printers — the models are in the address, so the page can be sent to someone. */
class CompareController extends Controller
{
    public function __invoke(Request $request): View
    {
        $asked = is_string($request->query('m')) ? array_filter(array_map('trim', explode(',', $request->query('m')))) : [];
        $groups = ProductCompare::groups($asked);
        $wanted = $request->query('g');
        $active = is_string($wanted) && $groups->has($wanted) ? $wanted
            : ($groups->search(fn ($g) => $g['products']->count() > 1) ?: $groups->keys()->first());

        $products = $active ? $groups[$active]['products'] : collect();
        if ($products->count() > 1) {
            DailyStats::compared($request, $products->pluck('model_number')->all());
        }

        $shown = $groups->flatMap(fn ($g) => $g['products']->pluck('slug'));

        return view('catalog.compare', [
            'groups' => $groups,
            'active' => $active,
            'products' => $products,
            'sections' => $products->isEmpty() ? [] : ProductCompare::sections($products),
            'prices' => Pricing::summaries($products->pluck('id')->all()),
            'gone' => array_values(array_diff($asked, $shown->all())),   // hidden or deleted models leave the visitor's list
            'others' => $active && $products->count() < ProductCompare::MAX ? Product::published()
                ->whereHas('category', fn ($q) => $q->where('slug', $active)->orWhereHas('parent', fn ($p) => $p->where('slug', $active)))
                ->whereNotIn('id', $products->pluck('id'))->with('category.translations')->orderBy('model_number')->get(['id', 'slug', 'model_number', 'category_id'])
                ->groupBy(fn (Product $p) => $p->category->name())->sortKeys() : collect(),
            'link' => fn (array $slugs, string $group) => route('compare').'?m='.implode(',', $slugs).'&g='.$group,
            'all' => $shown->all(),
        ]);
    }
}
