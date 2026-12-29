<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $xml = Cache::remember('sitemap.xml', 3600, function () {
            $urls = [
                ['loc' => route('home'), 'priority' => '1.0', 'changefreq' => 'daily'],
                ['loc' => route('catalog'), 'priority' => '0.9', 'changefreq' => 'daily'],
                ['loc' => route('partners.index'), 'priority' => '0.8', 'changefreq' => 'weekly'],
                ['loc' => route('support.service'), 'priority' => '0.6', 'changefreq' => 'monthly'],
                ['loc' => route('partners.join'), 'priority' => '0.6', 'changefreq' => 'monthly'],
                ['loc' => route('partners.terms'), 'priority' => '0.4', 'changefreq' => 'monthly'],
                ['loc' => route('about'), 'priority' => '0.5', 'changefreq' => 'monthly'],
                ['loc' => route('contact'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ];

            $urls[] = ['loc' => route('solutions.index'), 'priority' => '0.8', 'changefreq' => 'weekly'];
            foreach (\App\Support\Solutions::valueIds() as $key => $id) {
                if (\App\Support\Solutions::products($id)->exists()) {
                    $urls[] = ['loc' => route('solutions.show', $key), 'priority' => '0.7', 'changefreq' => 'weekly'];
                }
            }

            $withProducts = Category::tree()->flatMap(fn ($root) => collect([$root])->concat($root->children))->where('products_count', '>', 0);
            foreach ($withProducts as $category) {
                $urls[] = [
                    'loc'        => route('catalog.category', $category->slug),
                    'priority'   => '0.8',
                    'changefreq' => 'weekly',
                ];
            }

            foreach (Product::published()->with('category', 'photos')->get() as $product) {
                $urls[] = [
                    'loc'        => route('products.show', ['category' => $product->category->slug, 'slug' => $product->slug]),
                    'lastmod'    => $product->updated_at?->toAtomString(),
                    'priority'   => '0.7',
                    'changefreq' => 'weekly',
                    'images'     => $product->photos->take(5)->map(fn ($p) => url($p->url))->all(),
                ];
            }

            $urls[] = ['loc' => route('support.index'), 'priority' => '0.7', 'changefreq' => 'weekly'];
            foreach (\App\Models\KbArticle::published()->get(['slug', 'updated_at']) as $article) {
                $urls[] = [
                    'loc'        => route('support.show', $article->slug),
                    'lastmod'    => $article->updated_at?->toAtomString(),
                    'priority'   => '0.6',
                    'changefreq' => 'monthly',
                ];
            }

            $urls[] = ['loc' => route('support.drivers.index'), 'priority' => '0.7', 'changefreq' => 'weekly'];
            foreach (Product::published()->whereHas('files')->get(['slug', 'updated_at']) as $product) {
                $urls[] = [
                    'loc'        => route('support.drivers.show', $product->slug),
                    'lastmod'    => $product->updated_at?->toAtomString(),
                    'priority'   => '0.6',
                    'changefreq' => 'monthly',
                ];
            }

            foreach (\App\Models\Company::listed()->whereNotNull('slug')->get(['slug', 'updated_at']) as $company) {
                $urls[] = [
                    'loc'        => route('partners.show', $company->slug),
                    'lastmod'    => $company->updated_at?->toAtomString(),
                    'priority'   => '0.6',
                    'changefreq' => 'weekly',
                ];
            }

            return '<' . '?xml version="1.0" encoding="UTF-8"?' . '>' . "\n" . view('sitemap', compact('urls'))->render();
        });

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }
}
