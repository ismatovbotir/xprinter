<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/**
 * Public, read-only master catalog for other platforms (marketplaces, dealer sites, 1C, POS vendors).
 *
 *   GET /api/v1/catalog.json      categories + products (uz/ru/en, specs, photos, video)
 *   GET /api/v1/categories.json   category tree only
 *
 * The JSON is built once and kept in cache until catalog data changes (models call forget()).
 * Responses carry an ETag, so clients polling with If-None-Match get a cheap 304.
 * Dealer prices are deliberately not part of the master feed.
 */
class CatalogFeedController extends Controller
{
    public const VERSION = 1;
    private const LANGS = ['uz', 'ru', 'en'];
    private const KEYS = ['catalog' => 'feed.catalog.v1', 'categories' => 'feed.categories.v1'];

    public function catalog(Request $request): Response
    {
        return $this->respond($request, Cache::rememberForever(self::KEYS['catalog'], fn () => $this->encode([
            'categories' => $this->categoryList(),
            'products'   => $this->products(),
        ])));
    }

    public function categories(Request $request): Response
    {
        return $this->respond($request, Cache::rememberForever(self::KEYS['categories'], fn () => $this->encode([
            'categories' => $this->categoryList(),
        ])));
    }

    public static function forget(): void
    {
        foreach (self::KEYS as $key) {
            Cache::forget($key);
        }
    }

    private function categoryList(): array
    {
        return Category::with('translations')->orderBy('sort_order')->orderBy('id')->get()
            ->map(fn (Category $c) => [
                'id'         => $c->id,
                'slug'       => $c->slug,
                'parent_id'  => $c->parent_id,
                'sort_order' => $c->sort_order,
                'name'       => $this->names($c->translations, 'name'),
                'url'        => route('catalog.category', $c->slug),
            ])->all();
    }

    private function products(): array
    {
        return Product::published()->with([
            'category', 'categories:id,slug', 'translations', 'photos', 'units', 'fits' => fn ($q) => $q->published(),
            'parameterValues.translations', 'parameterValues.parameter.translations',
        ])->orderBy('id')->get()->map(fn (Product $p) => [
            'id'          => $p->id,
            'slug'        => $p->slug,
            'model'       => $p->model_number,
            'category'    => $p->category?->slug,
            'categories'  => collect([$p->category?->slug])->merge($p->categories->pluck('slug'))->filter()->unique()->values()->all(),
            'name'        => $this->names($p->translations, 'name'),
            'description' => $this->names($p->translations, 'description'),
            'url'         => $p->category ? route('products.show', [$p->category->slug, $p->slug]) : null,
            'images'      => $p->photos->map(fn ($photo) => asset('storage/' . $photo->path))->values()->all(),
            'video_url'   => $p->video_url,
            'parameters'  => $p->parameterValues->groupBy('parameter_id')->map(fn ($values) => [
                'name'   => $this->names($values->first()->parameter?->translations ?? collect(), 'name'),
                'values' => $values->map(fn ($v) => $this->names($v->translations, 'name'))->values()->all(),
            ])->values()->all(),
            'fits'        => $p->fits->pluck('slug')->all(),   // spare parts and accessories only
            'units'       => ['pcs' => 1] + $p->units->pluck('quantity', 'unit')->all(),
            'specs'       => $p->publicSpecs() ?: (object) [],
            'updated_at'  => $p->updated_at?->toIso8601String(),
        ])->all();
    }

    private function names($translations, string $field): array
    {
        return collect(self::LANGS)->mapWithKeys(fn ($lang) => [
            $lang => $translations->firstWhere('lang', $lang)?->{$field},
        ])->all();
    }

    private function encode(array $payload): string
    {
        return json_encode([
            'version'      => self::VERSION,
            'generated_at' => now()->toIso8601String(),
            'source'       => config('app.url'),
            'languages'    => self::LANGS,
        ] + $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function respond(Request $request, string $json): Response
    {
        $etag = '"' . md5($json) . '"';
        $headers = [
            'Content-Type'                => 'application/json; charset=utf-8',
            'Cache-Control'               => 'public, max-age=900',
            'ETag'                        => $etag,
            'Access-Control-Allow-Origin' => '*',
        ];

        if (in_array($etag, $request->getETags(), true)) {
            return response('', 304, $headers);
        }

        return response($json, 200, $headers);
    }
}
