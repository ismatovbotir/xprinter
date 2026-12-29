<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Parameter;
use App\Models\Product;
use App\Services\DailyStats;
use App\Services\PageViews;
use App\Services\Pricing;
use App\Services\ProductDatasheet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::tree();
        $search = $this->searchTerm($request, 'search');
        $sort   = $request->input('sort', 'stock');

        $products = Product::published()->with(['translations', 'category.translations', 'category.parent'])
            ->search($search)
            ->when($sort === 'model',  fn($q) => $q->orderBy('model_number'))
            ->when($sort === 'name',   fn($q) => $q->orderByRaw(
                'COALESCE((SELECT name FROM product_translations WHERE product_id = products.id AND lang = ? LIMIT 1), model_number)',
                [app()->getLocale()]
            ))
            ->when($sort === 'newest', fn($q) => $q->printersFirst()->latest())
            ->when($sort === 'price', fn($q) => $q->cheapestFirst()->printersFirst()->latest())
            ->when(!in_array($sort, ['model', 'name', 'newest', 'price'], true), fn($q) => $q->sellingFirst()->printersFirst()->latest())
            ->paginate(12)
            ->withQueryString();

        DailyStats::search($request, 'search', $search, $products->total());
        $priceSummaries = Pricing::summaries($products->pluck('id')->all());

        return view('catalog.index', compact('products', 'categories', 'search', 'sort', 'priceSummaries'))
            ->with('activeCategory', null);
    }

    public function category(Request $request, string $slug): View
    {
        $categories     = Category::tree();
        $activeCategory = Category::with(['translations', 'parent.translations'])->where('slug', $slug)->firstOrFail();

        // Parts are looked for by printer: "what fits my XP-365B?"
        $printers = $activeCategory->isPart() ? Product::published()->whereHas('fittingParts', fn ($q) => $q->published())->orderBy('model_number')->get(['id', 'slug', 'model_number']) : collect();
        $printer = $printers->firstWhere('slug', $request->query('printer'));
        $features = $this->features($request, $activeCategory);
        $search         = $this->searchTerm($request, 'search');
        $sort           = $request->input('sort', 'stock');

        $products = Product::published()->with(['translations', 'category.translations', 'category.parent'])
            ->inCategories($activeCategory->selfAndChildIds())
            ->when($printer, fn ($q) => $q->whereHas('fits', fn ($f) => $f->whereKey($printer->id)))
            // Two values of one parameter: a model with either of them. Different parameters: both.
            ->tap(fn ($q) => $features->where('active', true)->groupBy('parameter.id')->each(
                fn (Collection $f) => $q->whereHas('parameterValues', fn ($v) => $v->whereKey($f->pluck('value')->all()))
            ))
            ->search($search)
            ->when($sort === 'model',  fn($q) => $q->orderBy('model_number'))
            ->when($sort === 'name',   fn($q) => $q->orderByRaw(
                'COALESCE((SELECT name FROM product_translations WHERE product_id = products.id AND lang = ? LIMIT 1), model_number)',
                [app()->getLocale()]
            ))
            ->when($sort === 'newest', fn($q) => $q->printersFirst()->latest())
            ->when($sort === 'price', fn($q) => $q->cheapestFirst()->printersFirst()->latest())
            ->when(!in_array($sort, ['model', 'name', 'newest', 'price'], true), fn($q) => $q->sellingFirst()->printersFirst()->latest())
            ->paginate(12)
            ->withQueryString();

        DailyStats::search($request, 'search', $search, $products->total());
        $priceSummaries = Pricing::summaries($products->pluck('id')->all());

        return view('catalog.index', compact('products', 'categories', 'activeCategory', 'search', 'sort', 'priceSummaries', 'printers', 'printer', 'features'));
    }

    /**
     * Checkboxes of a section: its yes/no parameters (linerless, auto-cutter) and the values of
     * parameters marked as a filter (work environment: kitchen). One that every model
     * or no model here has would not narrow the list, so it is left out unless it is ticked.
     *
     * @return Collection<int, array{id: int|string, parameter: Parameter, name: string, value: int, count: int, active: bool}>
     */
    private function features(Request $request, Category $category): Collection
    {
        $ticked = array_filter((array) $request->query('has'), 'is_scalar');
        $here = fn () => Product::published()->inCategories($category->selfAndChildIds());
        $total = $here()->count();

        return $category->parameters()->where(fn ($q) => $q->where('type', 'boolean')->orWhere('is_filter', true))
            ->with('translations', 'values.translations')->get()
            ->flatMap(fn (Parameter $p) => $p->type === 'boolean'
                ? [['id' => $p->id, 'parameter' => $p, 'name' => $p->name(), 'value' => (int) $p->yesValueId()]]
                : $p->values->map(fn ($v) => ['id' => "v{$v->id}", 'parameter' => $p, 'name' => (string) ($v->translations->firstWhere('lang', app()->getLocale()) ?? $v->translations->first())?->name, 'value' => $v->id])->all())
            ->map(fn (array $f) => $f + [
                'count' => $f['value'] ? $here()->whereHas('parameterValues', fn ($q) => $q->whereKey($f['value']))->count() : 0,
                'active' => in_array((string) $f['id'], array_map('strval', $ticked), true),
            ])
            ->filter(fn (array $f) => $f['active'] || ($f['count'] > 0 && $f['count'] < $total))->values();
    }

    public function show(Request $request, string $category, string $slug): View
    {
        $product = Product::with([
            'translations',
            'category.translations',
            'category.parameters',
            'parameterValues.parameter.translations',
            'parameterValues.translations',
            'files',
            'leaflets',
            'photos',
            'units',
            'category.parent',
        ])->where('slug', $slug)->firstOrFail();
        abort_unless($product->visibleTo($request->user()), 404);

        if ($product->is_published) {
            PageViews::record($request, 'product', $product->id);
        }

        $related = Product::published()->with(['translations', 'category.translations', 'category.parent'])
            ->where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->sellingFirst()
            ->limit(3)
            ->get();

        // Part page: the printers it fits. Printer page: its accessories and spare parts.
        $fits = $product->isPart() ? $product->fits()->published()->with('category')->get() : collect();
        $partGroups = $product->isPart() ? collect() : $product->fittingParts()->published()
            ->with(['translations', 'category.translations', 'category.parent'])->get()
            ->groupBy(fn (Product $p) => $p->category->parent?->slug ?? $p->category->slug)->sortKeys();

        // Every approved dealer's public retail price: in stock first, then by region and city,
        // the cheapest first within one city. Dealers without an address go last.
        $offers = Pricing::offersFor($product)
            ->map(fn (array $o) => $o + ['places' => $o['company']->places()])
            ->sortBy([
                fn ($a, $b) => $b['available'] <=> $a['available'],
                fn ($a, $b) => ($a['places'] === []) <=> ($b['places'] === []),
                fn ($a, $b) => ($a['places'][0] ?? '') <=> ($b['places'][0] ?? ''),
                fn ($a, $b) => ($a['price'] ?? PHP_INT_MAX) <=> ($b['price'] ?? PHP_INT_MAX),
            ])->values();

        // Knowledge base: setup / troubleshooting articles for this model or its category.
        $supportArticles = \App\Models\KbArticle::published()
            ->with('translations')
            ->forProduct($product)
            ->orderByRaw("case type when 'troubleshooting' then 0 when 'settings' then 1 when 'driver' then 2 else 3 end")
            ->orderBy('sort_order')
            ->limit(6)
            ->get();

        $priceSummaries = Pricing::summaries($related->concat($fits)->concat($partGroups->flatten())->pluck('id')->unique()->all());

        return view('catalog.show', compact('product', 'related', 'offers', 'supportArticles', 'fits', 'partGroups', 'priceSummaries'));
    }

    /** Data for the PDF that resources/js/datasheet.js builds in the browser. */
    public function datasheet(Request $request, string $category, string $slug): JsonResponse
    {
        $product = Product::with([
            'translations', 'photos', 'category.translations', 'category.parameters',
            'parameterValues.parameter.translations', 'parameterValues.translations', 'leaflets',
        ])->where('slug', $slug)->firstOrFail();
        abort_unless($product->visibleTo($request->user()), 404);
        $lang = in_array($request->query('lang'), ProductDatasheet::LANGS, true) ? $request->query('lang') : app()->getLocale();

        return response()->json(ProductDatasheet::data($product, $lang))->header('X-Robots-Tag', 'noindex');
    }
}
