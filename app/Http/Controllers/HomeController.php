<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Category;
use App\Models\CompanyProduct;
use App\Models\HomeContent;
use App\Models\Product;
use App\Models\Region;
use App\Services\Pricing;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $banners = Banner::active()->get();

        // Spare parts and accessories have a block of their own, visible even before parts are added.
        [$partRoots, $categories] = Category::tree()->partition(fn (Category $c) => in_array($c->slug, Category::PART_ROOTS, true));
        $categories = $categories->where('products_count', '>', 0)->values();

        $featured = Cache::remember('home.featured', 600, function () {
            $candidates = Product::published()->printers()->with(['translations', 'category.translations', 'category.parent'])->sellingFirst()->latest()->limit(24)->get();
            $sold = Pricing::summaries($candidates->pluck('id')->all());

            // On sale first, then models with a real photo; otherwise the query's order (most dealers, newest) stays.
            return $candidates->sortBy(fn (Product $p) => (isset($sold[$p->id]) ? 0 : 2) + ($p->hasRealPhoto() ? 0 : 1))->take(6)->values();
        });
        $priceSummaries = Pricing::summaries($featured->pluck('id')->all());

        // With enough models on sale show only those, otherwise the block is about new models.
        $selling = $featured->filter(fn (Product $p) => isset($priceSummaries[$p->id]));
        $onSale = $selling->count() >= 3;
        $featured = $onSale ? $selling->take($selling->count() >= 6 ? 6 : 3) : $featured;   // full rows of three

        $content = HomeContent::current();

        [$heroSlides, $scenarioModels] = $this->showcase($content, app()->getLocale());

        $slidePrices = Pricing::summaries(array_column($heroSlides, 'id'));

        $dealers = PartnerDirectoryController::publicQuery()->limit(6)->get();
        // The numbers on the page are counted, never typed: published printer models and what dealers sell right now.
        $modelsCount = Product::published()->printers()->count();
        $offersCount = CompanyProduct::where('is_available', true)
            ->whereHas('company', fn ($q) => $q->listed())
            ->whereHas('product', fn ($q) => $q->published())->count();
        $regions = Region::with('translations')->whereHas('cities.addresses.company', fn ($q) => $q->listed())->get();
        $regionsCount = Region::count();
        $categoryPhotos = $this->categoryPhotos($categories);

        return view('welcome', compact('banners', 'categories', 'partRoots', 'featured', 'content', 'heroSlides', 'slidePrices', 'scenarioModels',
            'priceSummaries', 'onSale', 'dealers', 'modelsCount', 'offersCount', 'regions', 'regionsCount', 'categoryPhotos'));
    }

    /** @return array<int, string[]> category id => up to four product photos for its tile, models on sale first */
    private function categoryPhotos(Collection $categories): array
    {
        return Cache::remember('home.category-photos', 600, fn () => $categories->mapWithKeys(fn (Category $c) => [
            $c->id => Product::published()->inCategories($c->selfAndChildIds())->whereNotNull('photo')
                // Photos imported from the factory ("xpt-") are real; other early ones may be placeholders.
                ->orderByRaw("CASE WHEN photo LIKE 'products/xpt-%' THEN 0 ELSE 1 END")
                ->sellingFirst()->orderBy('id')->limit(4)->pluck('photo')
                ->map(fn ($path) => Storage::disk('public')->url($path))->all(),
        ])->all());
    }

    /**
     * Products the admin picked for the hero carousel and the use-case cards
     * (Admin → Bosh sahifa), resolved to plain arrays for the view.
     */
    private function showcase(HomeContent $content, string $lang): array
    {
        return Cache::remember("home.shelf.{$lang}", 600, function () use ($content, $lang) {
            $heroIds     = $content->heroProductIds();
            $scenarioIds = $content->scenarioProductIds();

            $products = Product::published()->with([
                'translations',
                'category.translations',
            ])
                ->whereIn('id', array_unique(array_merge($heroIds, ...array_values($scenarioIds))))
                ->get()
                ->keyBy('id');

            $url = fn(Product $p) => $p->category
                ? route('products.show', [$p->category->slug, $p->slug])
                : route('catalog');

            $name = fn($translations) => $translations->firstWhere('lang', $lang)?->name
                ?? $translations->first()?->name;

            $hero = collect($heroIds)->map(fn($id) => $products[$id] ?? null)->filter()->map(fn(Product $p) => [
                'id'      => $p->id,
                'model'   => $p->model_number,
                'photo'   => $p->photo ? Storage::disk('public')->url($p->photo) : null,
                'type'    => $p->category ? $name($p->category->translations) : null,
                'url'     => $url($p),
            ])->values()->all();

            $scenarios = collect($scenarioIds)->map(fn($ids) => collect($ids)
                ->map(fn($id) => $products[$id] ?? null)->filter()
                ->map(fn(Product $p) => ['model' => $p->model_number, 'url' => $url($p)])
                ->values()->all()
            )->all();

            return [$hero, $scenarios];
        });
    }

    public static function forgetShowcase(): void
    {
        foreach (['uz', 'ru', 'en'] as $lang) {
            Cache::forget("home.shelf.{$lang}");
        }
        Cache::forget('home.category-photos');
    }
}
