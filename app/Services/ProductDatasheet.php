<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductLeaflet;
use App\Models\SiteSetting;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Data for the product leaflet (PDF). The admin edits the texts at /admin/products/{id}/leaflet; a field the
 * admin left alone comes from the product card. The PDF itself is drawn in the visitor's browser
 * (resources/js/datasheet.js), so the server only sends this JSON.
 */
class ProductDatasheet
{
    public const LANGS = ['uz', 'ru', 'en'];

    /** Section => words found in factory spec names (English). The first match wins; the rest go to "printing". */
    private const SECTIONS = [
        'barcode' => ['barcode', 'bar code', 'extension character'],
        'environment' => ['environment', 'humidity', 'operating temp', 'storage temp', 'temperature'],
        'reliability' => ['life', 'reliability'],
        'power' => ['power', 'battery', 'charging', 'cash drawer', 'printer input', 'adaptor', 'adapter', 'voltage'],
        'software' => ['emulation', 'driver', 'utility', 'sdk', 'software', 'operating system', 'system', 'command'],
        'physical' => ['weight', 'dimension', 'accessories', 'options', 'size (', 'colour', 'color', 'others'],
    ];

    private const ORDER = ['printing', 'barcode', 'power', 'physical', 'environment', 'reliability', 'software'];

    /** Factory terms we don't repeat: the factory's term depends on the production date. */
    private const SKIP = ['printer warranty', 'warranty'];

    public static function data(Product $product, ?string $lang = null): array
    {
        $lang ??= app()->getLocale();
        $tr = fn ($model) => $model?->translations->firstWhere('lang', $lang) ?? $model?->translations->firstWhere('lang', 'uz');
        $t = $tr($product);
        $url = $product->category
            ? route('products.show', ['category' => $product->category->slug, 'slug' => $product->slug])
            : route('catalog');
        $settings = SiteSetting::current();

        $photos = $product->photos->map->url->values();
        if ($photos->isEmpty() && $product->photo) {
            $photos = collect([Storage::disk('public')->url($product->photo)]);
        }

        $texts = self::texts($product, $lang);

        return [
            'model' => $product->model_number,
            'name' => $t?->name ?: $product->model_number,
            'category' => $tr($product->category)?->name,
            'description' => $texts['description'],
            'features' => array_values(array_filter(array_map('trim', explode("\n", $texts['features'])))),
            // Path only: the browser may read image pixels only from the same origin.
            'photos' => $photos->take(10)->map(fn ($u) => parse_url($u, PHP_URL_PATH))->all(),
            'logo' => '/images/xprinter-wordmark.webp',
            'sections' => self::parseSpecs($texts['specs']),
            'url' => $url,
            'qr' => self::qr($url),
            'contacts' => array_values(array_filter([$settings->phone, $settings->email, $settings->telegram ? '@'.ltrim($settings->telegram, '@') : null])),
            'filename' => Str::of($product->model_number)->replaceMatches('/[^A-Za-z0-9\-]+/', '-')->trim('-').'-'.$lang.'.pdf',
            'labels' => [
                'features' => __('datasheet.features', [], $lang),
                'specs' => __('datasheet.specs', [], $lang),
                'scan' => __('datasheet.scan', [], $lang),
                'platform' => __('datasheet.platform', [], $lang),
                'note' => __('datasheet.note', ['date' => now(PageViews::TIMEZONE)->format('d.m.Y')], $lang),
            ],
        ];
    }

    /**
     * Leaflet texts as the admin edits them: features one per line; specs as "# Section" and "Name: value" lines.
     *
     * @return array{description: string, features: string, specs: string}
     */
    public static function texts(Product $product, string $lang, bool $auto = false): array
    {
        $tr = fn ($model) => $model?->translations->firstWhere('lang', $lang) ?? $model?->translations->firstWhere('lang', 'uz');

        // Some English texts are only a list of section headings, not a description.
        $description = trim(strip_tags(str_replace("\r\n", "\n", (string) $tr($product)?->description)));
        $texts = [
            'description' => str_starts_with($description, '•') ? '' : self::clean($description),
            'features' => implode("\n", self::features($product, $tr)),
            'specs' => collect(self::sections($product->specs ?? [], $lang))->map(fn ($s) => "# {$s['title']}\n"
                .implode("\n", array_map(fn ($r) => str_replace("\n", ' ', "{$r[0]}: {$r[1]}"), $s['rows'])))->implode("\n\n"),
        ];
        if ($auto) {
            return $texts;
        }

        $own = array_filter($product->leaflets->firstWhere('lang', $lang)?->only(ProductLeaflet::FIELDS) ?? []);

        return array_map(self::clean(...), $own) + $texts;
    }

    /** @return array<int, array{title: string, rows: array<int, array{0: string, 1: string}>}> */
    public static function specSections(Product $product, string $lang): array
    {
        return self::parseSpecs(self::texts($product, $lang)['specs']);
    }

    private static function parseSpecs(string $text): array
    {
        $sections = [];
        foreach (array_filter(array_map('trim', explode("\n", $text))) as $line) {
            if (str_starts_with($line, '#')) {
                $sections[] = ['title' => trim($line, '# '), 'rows' => []];

                continue;
            }
            $sections = $sections ?: [['title' => '', 'rows' => []]];
            [$name, $value] = array_map('trim', explode(':', $line, 2)) + [1 => ''];
            $sections[array_key_last($sections)]['rows'][] = [$name, $value];
        }

        return array_values(array_filter($sections, fn ($s) => $s['rows']));
    }

    /** @return string[] key parameters in the visitor's language, e.g. "Paper width: 80 mm" */
    private static function features(Product $product, callable $tr): array
    {
        return $product->parameterRows()->map(function ($row) use ($tr) {
            $parameter = $row['parameter'];
            $name = $tr($parameter)?->name;
            $values = $row['values']->map(fn ($v) => $tr($v)?->name)->filter()->implode(', ');
            if (! $name || $values === '') {
                return null;
            }

            $english = fn ($m) => strtolower((string) $m->translations->firstWhere('lang', 'en')?->name);
            if ($parameter->type === 'boolean') {
                return $english($row['values']->first()) === 'yes' ? $name : null;
            }
            if ($english($parameter) === 'resolution' && preg_match('/^[\d, ]+$/', $values)) {
                $values .= ' dpi';
            }

            return self::clean("{$name}: {$values}");
        })->filter()->values()->all();
    }

    /** @return array<int, array{title: string, rows: array<int, array{0: string, 1: string}>}> */
    private static function sections(array $specs, string $lang): array
    {
        $groups = [];
        foreach ($specs as $key => $value) {
            $value = self::uniqueParts(self::clean(is_array($value) ? implode(', ', $value) : (string) $value));
            $plain = strtolower(trim((string) $key));
            // "Operati" is a leftover of the catalog import: the factory page's text was cut there.
            if ($value === '' || $value === 'Operati' || in_array($plain, self::SKIP, true)) {
                continue;
            }

            $section = collect(self::SECTIONS)->search(fn ($words) => Str::contains($plain, $words)) ?: 'printing';
            $groups[$section][] = [self::label((string) $key, $lang), $value];
        }

        return collect(self::ORDER)->filter(fn ($s) => isset($groups[$s]))
            ->map(fn ($s) => ['title' => __("datasheet.section_{$s}", [], $lang), 'rows' => $groups[$s]])
            ->values()->all();
    }

    /** Common factory spec names in the visitor's language; rare ones stay in English. */
    private static function label(string $key, string $lang): string
    {
        $slug = Str::slug(str_replace('.', ' ', $key), '_');
        $terms = $lang === 'en' ? [] : __('datasheet.terms', [], $lang);

        return $terms[$slug] ?? self::clean($key);
    }

    /** "256 KB / 256 KB / 256 KB" (one per factory variant) → "256 KB". */
    private static function uniqueParts(string $value): string
    {
        return implode(' / ', array_unique(array_map('trim', explode(' / ', $value))));
    }

    /** Replace factory typography the PDF font has no glyphs for. */
    private static function clean(string $text): string
    {
        $text = strtr($text, ['℃' => '°C', '℉' => '°F', '、' => ', ', '～' => '~', '，' => ', ', '：' => ': ', '；' => '; ', '（' => '(', '）' => ')',
            'φ' => 'Ø', 'Φ' => 'Ø', 'μ' => 'µ', '①' => '1) ', '②' => '2) ', '③' => '3) ', "\u{00A0}" => ' ', "\u{3000}" => ' ']);

        return rtrim(trim(preg_replace('/[ \t]+/', ' ', $text)), ', ');
    }

    /** QR modules as rows of "0"/"1". @return string[] */
    private static function qr(string $url): array
    {
        $matrix = Encoder::encode($url, ErrorCorrectionLevel::M())->getMatrix();

        return array_map(
            fn ($y) => implode('', array_map(fn ($x) => (string) $matrix->get($x, $y), range(0, $matrix->getWidth() - 1))),
            range(0, $matrix->getHeight() - 1),
        );
    }
}
