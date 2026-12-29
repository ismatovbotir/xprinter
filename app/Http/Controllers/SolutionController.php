<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\KbArticle;
use App\Models\Product;
use App\Services\Pricing;
use App\Support\Solutions;
use Illuminate\View\View;

class SolutionController extends Controller
{
    /** Cards of one section on the page; the rest are in the catalog, already filtered. */
    private const CARDS = 6;

    public function index(): View
    {
        $counts = collect(Solutions::valueIds())->map(fn (int $id) => Solutions::products($id)->count());

        return view('solutions.index', compact('counts'));
    }

    public function show(string $solution): View
    {
        $info = Solutions::ALL[$solution];
        $valueId = Solutions::valueIds()[$solution] ?? null;

        // By main section, the one with more models first; on sale before the others.
        $groups = Solutions::products($valueId)
            ->with(['translations', 'category.translations', 'category.parent.translations'])
            ->sellingFirst()->orderBy('model_number')->get()
            ->groupBy(fn (Product $p) => ($p->category->parent ?? $p->category)->slug)
            ->sortByDesc(fn ($models) => $models->count())
            ->map(fn ($models) => [
                'category' => $models[0]->category->parent ?? $models[0]->category,
                'total' => $models->count(),
                'models' => $models->take(self::CARDS),
                'url' => route('catalog.category', ['slug' => ($models[0]->category->parent ?? $models[0]->category)->slug, 'has' => ["v{$valueId}"]]),
            ]);

        $sections = Category::whereIn('slug', $info['sections'])->with('translations')->get()->keyBy('slug');
        $articles = KbArticle::published()->with('translations')->whereIn('slug', $info['articles'])->get()
            ->sortBy(fn (KbArticle $a) => array_search($a->slug, $info['articles'], true));
        $priceSummaries = Pricing::summaries($groups->pluck('models')->flatten()->pluck('id')->all());

        return view('solutions.show', compact('solution', 'info', 'groups', 'sections', 'articles', 'priceSummaries'));
    }
}
