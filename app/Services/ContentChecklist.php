<?php

namespace App\Services;

use App\Livewire\Admin\ProductForm;
use App\Models\File;
use App\Models\Product;
use App\Models\ProductTranslation;
use Illuminate\Support\Collection;

/** What each printer model still lacks before its page is complete: photos, specs, parameters, a driver, its own text. */
class ContentChecklist
{
    /** check => tab of the product form where it is fixed; the driver is uploaded on its own page */
    public const CHECKS = ['photo' => 'photo', 'specs' => 'specs', 'parameters' => 'parameters', 'driver' => null, 'text' => 'content'];

    /** A factory sheet has 15–30 rows; with fewer the specs tab and the PDF look empty. */
    public const MIN_SPECS = 5;

    /** Endings of the sentence XprinterCatalogSeeder builds from parameters when a model has no text. */
    private const AUTO_ENDINGS = ["O'zbekistonda rasmiy kafolat va servis bilan.", 'Официальная гарантия и сервис в Узбекистане.'];

    /**
     * Published models first, then those that lack more.
     *
     * @return Collection<int, array{product: Product, missing: array<string, string>}> missing: check => what exactly
     */
    public static function rows(): Collection
    {
        $drivers = File::driverTypes()->ready()->where('kind', 'driver')->pluck('printer_type');

        return Product::printers()->with(['translations', 'category.translations', 'category.parent', 'category.parameters.translations', 'parameterValues'])
            ->withCount('photos')->orderBy('model_number')->get()
            ->map(fn (Product $p) => ['product' => $p, 'missing' => array_filter([
                'photo' => self::photo($p),
                'specs' => ($n = count($p->publicSpecs())) < self::MIN_SPECS ? "{$n} ta qator" : '',
                'parameters' => $p->missingSpecNames(),
                'driver' => $drivers->intersect([$p->printerType(), 'all'])->isEmpty() ? 'Fayl yo\'q' : '',
                'text' => self::textLanguages($p),
            ])])
            ->sortBy([fn ($a, $b) => $b['product']->is_published <=> $a['product']->is_published, fn ($a, $b) => count($b['missing']) <=> count($a['missing'])])
            ->values();
    }

    private static function photo(Product $product): string
    {
        return match (true) {
            ! $product->photo || ! $product->photos_count => 'Rasm yo\'q',
            ! $product->hasRealPhoto() => 'Haqiqiy surat emas',
            $product->photos_count < ProductForm::MIN_PHOTOS => "{$product->photos_count} / ".ProductForm::MIN_PHOTOS,
            default => '',
        };
    }

    /** Languages without a text written for this model, "UZ, RU". */
    private static function textLanguages(Product $product): string
    {
        return collect(['uz', 'ru', 'en'])->filter(fn ($lang) => ! self::isOwnText($product->translations->firstWhere('lang', $lang)))
            ->map(fn ($lang) => strtoupper($lang))->implode(', ');
    }

    public static function isOwnText(?ProductTranslation $translation): bool
    {
        $text = trim(strip_tags((string) $translation?->description));

        // The factory's bullet list and its title are not a description either.
        return $text !== '' && ! str_starts_with($text, '•') && ! str_ends_with($text, self::AUTO_ENDINGS[0])
            && ! str_ends_with($text, self::AUTO_ENDINGS[1]) && $text !== trim((string) $translation->name);
    }
}
