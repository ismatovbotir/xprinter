<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\KbArticle;
use App\Models\Product;
use App\Services\Pricing;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

/** /llms.txt: a short guide to the site for AI assistants (llmstxt.org), in English, always up to date. */
class LlmsController extends Controller
{
    public function __invoke(): Response
    {
        $text = Cache::remember('llms.txt', 3600, fn () => $this->build());

        return response($text, 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    private function build(): string
    {
        $name = fn ($model) => ($model->translations->firstWhere('lang', 'en') ?? $model->translations->first())?->name;
        $products = Product::published()->with('category', 'translations')->orderBy('model_number')->get();
        $prices = Pricing::summaries($products->pluck('id')->all());

        $lines = [
            '# Xprinter.uz', '',
            '> Platform of Xprinter thermal printer distributors, dealers and service centers in Uzbekistan: one catalog, prices of each verified dealer side by side, drivers, support and warranty service.', '',
            '- Several independent companies sell here. Xprinter.uz is neither the manufacturer nor the only distributor.',
            '- Dealers set their own prices, in Uzbek sum (UZS). A product page shows the current price of every dealer.',
            '- There is no online payment: the buyer sends a request on the product page, and the dealer calls back.',
            '- Delivery anywhere in Uzbekistan within 24 hours, by the dealer.',
            '- Factory warranty, counted from the production date, with service centers in Uzbekistan.',
            '- The site is in Uzbek (default), Russian and English: add ?lang=ru or ?lang=en to the address of a page.', '',
            '## Main pages', '',
            '- [Catalog]('.route('catalog').'): all models with prices',
            '- [Dealers and service centers]('.route('partners.index').'): companies by region',
            '- [Drivers and utilities]('.route('support.drivers.index').'): downloads for Windows, macOS and other systems',
            '- [Support]('.route('support.index').'): setup and troubleshooting',
            '- [Repair request]('.route('support.service').')',
            '- [Become a dealer]('.route('partners.join').')',
            '- [About]('.route('about').') and [contacts]('.route('contact').')',
            '- [Whole catalog as JSON]('.route('feed.catalog').'): specifications in three languages', '',
            '## Printers by kind of business', '',
        ];
        foreach (array_keys(\App\Support\Solutions::ALL) as $key) {
            $lines[] = '- ['.__("solutions.items.{$key}.name", [], 'en').']('.route('solutions.show', $key).'): '.__("solutions.items.{$key}.sub", [], 'en');
        }
        array_push($lines, '', '## Categories', '');

        foreach (Category::tree()->flatMap(fn ($root) => collect([$root])->concat($root->children))->where('products_count', '>', 0) as $category) {
            $lines[] = '- ['.($name($category) ?? $category->slug).']('.route('catalog.category', $category->slug).')';
        }

        array_push($lines, '', '## Models', '');
        foreach ($products as $product) {
            $from = $prices[$product->id]['from'] ?? null;
            $lines[] = "- [{$product->model_number}](".route('products.show', [$product->category->slug, $product->slug]).')'
                .($from ? ': from '.Pricing::format($from).' UZS' : '');
        }

        $articles = KbArticle::published()->with('translations')->get();
        if ($articles->isNotEmpty()) {
            array_push($lines, '', '## Support articles', '');
            foreach ($articles as $article) {
                $title = ($article->translations->firstWhere('lang', 'en') ?? $article->translations->first())?->title;
                $lines[] = "- [{$title}](".route('support.show', $article->slug).')';
            }
        }

        return implode("\n", $lines)."\n";
    }
}
