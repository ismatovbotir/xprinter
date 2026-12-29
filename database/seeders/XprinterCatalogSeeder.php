<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\CategoryParameter;
use App\Models\Parameter;
use App\Models\ParameterValue;
use App\Models\Product;
use App\Models\ProductParameterValue;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Master catalog: the full Xprinter range as published on xprintertech.com.
 *
 * Source: database/seeders/data/xprintertech-catalog.json (scraped 2026-11-29; see data/README.md).
 * Admin owns this data; dealers only pick models from it and set their own prices.
 *
 * Safe to re-run: categories and products are matched by slug / model, hand-written
 * translations are kept, only placeholder photos are replaced by real ones.
 * Set SEED_DOWNLOAD_IMAGES=false to skip downloading photos (e.g. offline).
 */
class XprinterCatalogSeeder extends Seeder
{
    /** slug => [uz, ru, en, parent slug, parameter keys (null = copy parent), singular product noun uz/ru] */
    private const TREE = [
        'receipt-printers'       => ['Chek printerlar', 'Принтеры чеков', 'Receipt Printers', null, ['paper_width', 'print_speed', 'interface', 'dpi', 'autocutter'], ['Chek printeri', 'Принтер чеков']],
        'receipt-80mm'           => ['80 mm seriya', 'Серия 80 мм', '80mm Series', 'receipt-printers', null, ['Chek printeri', 'Принтер чеков']],
        'receipt-58mm'           => ['58 mm seriya', 'Серия 58 мм', '58mm Series', 'receipt-printers', null, ['Chek printeri', 'Принтер чеков']],
        'receipt-76mm'           => ['76 mm seriya', 'Серия 76 мм', '76mm Series', 'receipt-printers', null, ['Chek printeri', 'Принтер чеков']],
        'receipt-scan-print'     => ['Skaner + printer (2 in 1)', 'Сканер и принтер 2 в 1', '2-in-1 Scan & Print Printers', 'receipt-printers', null, ['Skanerli chek printeri', 'Принтер чеков со сканером']],

        'label-printers'         => ['Etiketka printerlar', 'Принтеры этикеток', 'Label Printers', null, ['paper_width', 'print_speed', 'interface', 'dpi'], ['Etiketka printeri', 'Принтер этикеток']],
        'label-2inch'            => ['2 dyuym / 58 mm', '2 дюйма / 58 мм', '2 Inch / 58mm Series', 'label-printers', null, ['Etiketka printeri', 'Принтер этикеток']],
        'label-3inch'            => ['3 dyuym / 80 mm', '3 дюйма / 80 мм', '3 Inch / 80mm Series', 'label-printers', null, ['Etiketka printeri', 'Принтер этикеток']],
        'label-4inch'            => ['4 dyuymli shtrix-kod printerlar', '4-дюймовые принтеры штрихкодов', '4 Inch Barcode/Label Printers', 'label-printers', null, ['Etiketka printeri', 'Принтер этикеток']],
        'label-thermal-transfer' => ['Termotransfer seriya', 'Термотрансферная серия', 'Thermal Transfer Series', 'label-printers', null, ['Termotransfer printeri', 'Термотрансферный принтер']],
        'label-industrial'       => ['Sanoat etiketka printerlari', 'Промышленные принтеры этикеток', 'Industrial Label Printers', 'label-printers', null, ['Sanoat etiketka printeri', 'Промышленный принтер этикеток']],
        'label-shipping'         => ['Yuk etiketkasi printerlari', 'Принтеры транспортных этикеток', 'Shipping Label Printers', 'label-printers', null, ['Yuk etiketkasi printeri', 'Принтер транспортных этикеток']],
        'wristband-printers'     => ['Bilakuzuk printerlar', 'Принтеры для браслетов', 'Wristband Printers', 'label-printers', ['paper_width', 'print_speed', 'interface', 'dpi'], ['Bilakuzuk printeri', 'Принтер браслетов']],
        'label-rfid'             => ['RFID etiketka printerlari', 'RFID-принтеры этикеток', 'RFID Label Printers', 'label-printers', null, ['RFID printer', 'RFID-принтер']],

        'cloud-printers'         => ['Bulutli printerlar', 'Облачные принтеры', 'Cloud Printers', null, ['paper_width', 'print_speed', 'interface', 'dpi', 'autocutter'], ['Bulutli printer', 'Облачный принтер']],
        'linerless-printers'     => ['Tagliksiz etiketka printerlari', 'Принтеры этикеток без подложки', 'Linerless Label Printers', null, ['paper_width', 'print_speed', 'interface', 'dpi', 'autocutter'], ['Tagliksiz etiketka printeri', 'Принтер этикеток без подложки']],
        'kiosk-printers'         => ['Kiosk printerlar', 'Киосковые принтеры', 'Kiosk Printers', null, ['paper_width', 'print_speed', 'interface', 'dpi', 'autocutter'], ['Kiosk printeri', 'Киосковый принтер']],

        'mobile-printers'        => ['Mobil printerlar', 'Мобильные принтеры', 'Mobile Printers', null, ['paper_width', 'print_speed', 'dpi', 'connectivity'], ['Mobil printer', 'Мобильный принтер']],
        'mobile-receipt'         => ['Mobil chek printerlari', 'Мобильные принтеры чеков', 'Mobile Receipt Printers', 'mobile-printers', null, ['Mobil chek printeri', 'Мобильный принтер чеков']],
        'mobile-label'           => ['Mobil etiketka printerlari', 'Мобильные принтеры этикеток', 'Mobile Label Printers', 'mobile-printers', null, ['Mobil etiketka printeri', 'Мобильный принтер этикеток']],

        'dot-matrix-printers'    => ['Matritsali printerlar', 'Матричные принтеры', 'Dot Matrix Printers', null, ['paper_width', 'interface', 'autocutter'], ['Matritsali printer', 'Матричный принтер']],

        'consumer-electronics'   => ['Maishiy printerlar', 'Бытовые принтеры', 'Consumer Electronics', null, ['paper_width', 'print_speed', 'dpi', 'connectivity'], ['Portativ printer', 'Портативный принтер']],
        'consumer-a4'            => ['Portativ A4 printerlar', 'Портативные принтеры A4', 'Portable A4 Printers', 'consumer-electronics', null, ['Portativ A4 printer', 'Портативный принтер A4']],
        'consumer-a3'            => ['Portativ A3 printerlar', 'Портативные принтеры A3', 'Portable A3 Printers', 'consumer-electronics', null, ['Portativ A3 printer', 'Портативный принтер A3']],
        'consumer-tattoo'        => ['Tatu trafaret printerlari', 'Принтеры тату-трафаретов', 'Tattoo Printers', 'consumer-electronics', null, ['Tatu trafaret printeri', 'Принтер тату-трафаретов']],
        'consumer-label-maker'   => ['Etiketka yasovchilar', 'Портативные этикет-принтеры', 'Label Makers', 'consumer-electronics', null, ['Etiketka yasovchi', 'Портативный этикет-принтер']],
        'consumer-pocket'        => ['Cho\'ntak printerlari', 'Карманные принтеры', 'Pocket Printers', 'consumer-electronics', null, ['Cho\'ntak printeri', 'Карманный принтер']],
        'consumer-ai'            => ['AI printerlar', 'AI-принтеры', 'AI Printers', 'consumer-electronics', null, ['AI stiker printeri', 'AI-принтер наклеек']],

        // Things for printers (Category::PART_ROOTS); their products are linked to the printers they fit.
        'accessories'            => ['Qo\'shimcha qurilmalar', 'Дополнительные устройства', 'Optional accessories', null, [], ['Aksessuar', 'Аксессуар']],
        'addon-cutter'           => ['Kesgich (cutter)', 'Отрезчик (cutter)', 'Cutter', 'accessories', null, ['Kesgich', 'Отрезчик']],
        'addon-peeler'           => ['Etiketka ajratgich (peeler)', 'Отделитель этикеток (peeler)', 'Peeler', 'accessories', null, ['Etiketka ajratgich', 'Отделитель этикеток']],
        'addon-label-holder'     => ['Etiketka rulon ushlagichi', 'Держатель рулона этикеток', 'Label roll holder', 'accessories', null, ['Rulon ushlagichi', 'Держатель рулона']],
        'addon-paper-holder'     => ['Qog\'oz ushlagichlari', 'Держатели бумаги', 'Paper holders', 'accessories', null, ['Qog\'oz ushlagichi', 'Держатель бумаги']],
        'spare-parts'            => ['Ehtiyot qismlar', 'Запчасти', 'Spare parts', null, [], ['Ehtiyot qism', 'Запчасть']],
        'spare-print-heads'      => ['Termogolovkalar', 'Термоголовки', 'Print heads', 'spare-parts', null, ['Termogolovka', 'Термоголовка']],
        'spare-rollers'          => ['Rezina vallar', 'Прижимные валы', 'Platen rollers', 'spare-parts', null, ['Rezina val', 'Прижимной вал']],
        'spare-boards'           => ['Platalar', 'Платы', 'Boards', 'spare-parts', null, ['Plata', 'Плата']],
        'spare-power'            => ['Quvvat bloklari', 'Блоки питания', 'Power supplies', 'spare-parts', null, ['Quvvat bloki', 'Блок питания']],
    ];

    /** Interface parameter is picked by the dealer per listing (one model ships in several variants). */
    private const VARIANT_KEYS = ['interface'];

    private const PARAMETER_NAMES = [
        'paper_width'  => 'Qog\'oz kengligi',
        'print_speed'  => 'Chop etish tezligi',
        'dpi'          => 'Tiniqlik',
        'interface'    => 'Interfeys',
        'connectivity' => 'Ulanish',
        'autocutter'   => 'Avtokesuvchi',
    ];

    /** Placeholder photos generated by CatalogSeeder are tiny PNGs; real uploads are kept. */
    private const PLACEHOLDER_MAX_BYTES = 6000;

    private array $categories = [];
    private array $parameters = [];

    public function run(): void
    {
        $this->seedTree();
        $this->loadParameters();
        $this->linkParameters();

        $data = json_decode(file_get_contents(database_path('seeders/data/xprintertech-catalog.json')), true, flags: JSON_THROW_ON_ERROR);
        $bar  = $this->command?->getOutput()->createProgressBar(count($data['products']));

        $seen = [];
        foreach ($data['products'] as $def) {
            $seen[] = $this->seedProduct($def)->id;
            $bar?->advance();
        }
        $bar?->finish();
        $this->command?->newLine();
        array_push($seen, ...$this->seedOwnModels());

        $this->moveLegacyProducts($seen);

        Cache::forget('catalog.categories');
        Cache::forget('home.featured');
        \App\Http\Controllers\HomeController::forgetShowcase();
        \App\Http\Controllers\CatalogFeedController::forget();

        $this->command?->info(count($seen) . ' master-catalog products seeded.');
    }

    /** Only the sections for spare parts and accessories (Category::PART_ROOTS). */
    public function seedPartCategories(): void
    {
        $this->seedTree(Category::PART_ROOTS);
    }

    /**
     * data/own-models.json: models the factory site doesn't list, and parts for them. Photos are files next to it.
     *
     * @return list<int>
     */
    public function seedOwnModels(): array
    {
        $this->categories = $this->categories ?: Category::all()->keyBy('slug')->all();
        $this->parameters ?: $this->loadParameters();
        $data = json_decode(file_get_contents(database_path('seeders/data/own-models.json')), true, flags: JSON_THROW_ON_ERROR);

        return array_map(function (array $def) {
            $product = $this->seedProduct($def);
            // Only the first time: later the admin decides which printers a part fits.
            if ($product->wasRecentlyCreated && isset($def['fits'])) {
                $product->fits()->sync(Product::whereIn('model_number', $def['fits'])->pluck('id'));
            }

            return $product->id;
        }, $data['products']);
    }

    private function seedTree(?array $roots = null): void
    {
        $order = 0;
        foreach (self::TREE as $slug => [$uz, $ru, $en, $parent]) {
            if ($roots && ! in_array($parent ?? $slug, $roots, true)) {
                continue;
            }
            $category = Category::firstOrCreate(['slug' => $slug]);
            $category->update([
                'parent_id'  => $parent ? $this->categories[$parent]->id : null,
                'sort_order' => ++$order,
            ]);
            foreach (['uz' => $uz, 'ru' => $ru, 'en' => $en] as $lang => $name) {
                $category->translations()->updateOrCreate(['lang' => $lang], ['name' => $name]);
            }
            $this->categories[$slug] = $category;
        }
    }

    private function loadParameters(): void
    {
        foreach (self::PARAMETER_NAMES as $key => $uzName) {
            $param = Parameter::whereHas('translations', fn ($q) => $q->where('lang', 'uz')->where('name', $uzName))->first();
            if ($param) {
                $this->parameters[$key] = $param;
            } else {
                $this->command?->warn("Parameter '{$uzName}' missing — run CatalogSeeder first.");
            }
        }
    }

    private function linkParameters(): void
    {
        foreach (self::TREE as $slug => [, , , $parent, $keys]) {
            $keys ??= self::TREE[$parent][4] ?? [];
            foreach (array_values($keys) as $i => $key) {
                if (!isset($this->parameters[$key])) continue;
                CategoryParameter::updateOrCreate(
                    ['category_id' => $this->categories[$slug]->id, 'parameter_id' => $this->parameters[$key]->id],
                    ['sort_order' => $i + 1, 'is_variant' => in_array($key, self::VARIANT_KEYS, true)],
                );
            }
        }
    }

    private function seedProduct(array $def): Product
    {
        $category = $this->categories[$def['category']];
        // Drafts until the super admin publishes them; a repeat run doesn't change what was published.
        $product  = $this->findProduct($def['model']) ?? new Product(['slug' => $this->uniqueSlug($def['model'])]);

        $product->fill([
            'category_id'  => $category->id,
            'model_number' => $def['model'],
            'source_url'   => $def['source_url'] ?? null,
            'video_url'    => $def['video_url'] ?? $product->video_url,
            'specs'        => $def['specs'] ?: null,
        ])->save();

        $product->categories()->sync(
            collect($def['also_in'] ?? [])->map(fn ($slug) => $this->categories[$slug]->id ?? null)->filter()->all()
        );

        $this->seedTranslations($product, $def);
        $this->seedParameterValues($product, $def['params'] ?? []);
        $this->seedBoxUnit($product);
        $this->seedPhotos($product, $def['images'] ?? []);

        return $product;
    }

    /** Factory data "Packing": "24 units/carton". A quantity the admin already set is kept. */
    private function seedBoxUnit(Product $product): void
    {
        if (preg_match('/^(\d+)\s*units\/carton$/i', trim((string) ($product->specs['Packing'] ?? '')), $m) && $m[1] > 1) {
            $product->units()->firstOrCreate(['unit' => 'box'], ['quantity' => (int) $m[1]]);
        }
    }

    /** Matches by slug, or by any part of a combined model ("XP-V320L / XP-V330L" finds XP-V320L). */
    private function findProduct(string $model): ?Product
    {
        $parts = array_map('trim', explode('/', $model));

        return Product::where('slug', Str::slug($model))->first()
            ?? Product::whereIn('model_number', $parts)->first()
            ?? Product::whereIn('slug', array_map(fn ($p) => Str::slug($p), $parts))->first();
    }

    private function uniqueSlug(string $model): string
    {
        $base = Str::slug($model);
        $slug = $base;
        for ($i = 2; Product::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }
        return $slug;
    }

    /** Generated names/descriptions only fill gaps — hand-written texts are never overwritten. */
    private function seedTranslations(Product $product, array $def): void
    {
        [$nounUz, $nounRu] = self::TREE[$def['category']][5];
        $p = $def['params'] ?? [];

        $facts = fn (string $lang) => array_filter([
            isset($p['paper_width']) ? ['uz' => "qog'oz kengligi {$p['paper_width']}", 'ru' => 'ширина бумаги ' . $this->ru($p['paper_width'])][$lang] : null,
            isset($p['print_speed']) ? ['uz' => "tezlik {$p['print_speed']} gacha", 'ru' => 'скорость до ' . $this->ru($p['print_speed'])][$lang] : null,
            isset($p['dpi']) ? ['uz' => "tiniqlik {$p['dpi']} dpi", 'ru' => "разрешение {$p['dpi']} dpi"][$lang] : null,
            isset($p['interface']) ? ['uz' => 'interfeyslar: ' . implode(', ', $p['interface']), 'ru' => 'интерфейсы: ' . implode(', ', $p['interface'])][$lang] : null,
            isset($p['connectivity']) ? ['uz' => 'ulanish: ' . implode(', ', $p['connectivity']), 'ru' => 'подключение: ' . implode(', ', $p['connectivity'])][$lang] : null,
            ($p['autocutter'] ?? null) === 'yes' ? ['uz' => 'avtokesuvchi bor', 'ru' => 'с автообрезчиком'][$lang] : null,
        ]);

        $texts = $def['texts'] ?? [
            'uz' => [
                'name'        => "{$nounUz} {$def['model']}",
                'description' => "Xprinter {$def['model']} — " . mb_strtolower($nounUz) . ($facts('uz') ? ': ' . implode(', ', $facts('uz')) : '') . '. O\'zbekistonda rasmiy kafolat va servis bilan.',
            ],
            'ru' => [
                'name'        => "{$nounRu} {$def['model']}",
                'description' => "Xprinter {$def['model']} — " . mb_strtolower($nounRu) . ($facts('ru') ? ': ' . implode(', ', $facts('ru')) : '') . '. Официальная гарантия и сервис в Узбекистане.',
            ],
            'en' => [
                'name'        => $def['title'],
                'description' => $def['features'] ? implode("\n", array_map(fn ($f) => '• ' . $f, $def['features'])) : $def['title'],
            ],
        ];

        foreach ($texts as $lang => $text) {
            $existing = $product->translations()->where('lang', $lang)->first();
            if (!$existing) {
                $product->translations()->create(['lang' => $lang] + $text);
            } elseif (!$existing->description) {
                $existing->update(['description' => $text['description']]);
            }
        }
    }

    private function seedParameterValues(Product $product, array $params): void
    {
        if (!$params) return;

        $ids = [];
        foreach ($params as $key => $values) {
            $param = $this->parameters[$key] ?? null;
            if (!$param) continue;
            foreach ((array) $values as $value) {
                $ids[] = $this->parameterValue($param, $key, (string) $value)->id;
            }
        }

        // Master data owns these parameters: replace, don't accumulate. Others (linerless, …) are kept.
        ProductParameterValue::where('product_id', $product->id)
            ->whereIn('parameter_value_id', ParameterValue::whereIn('parameter_id', collect($this->parameters)->pluck('id'))->select('id'))
            ->delete();
        foreach (array_unique($ids) as $id) {
            ProductParameterValue::create(['product_id' => $product->id, 'parameter_value_id' => $id]);
        }
    }

    private function parameterValue(Parameter $param, string $key, string $value): ParameterValue
    {
        if ($key === 'autocutter') {
            $value = $value === 'yes' ? 'Ha' : "Yo'q";
        }

        // Match on the en name: it always stores the raw value, while uz may be rewritten
        // (e.g. "Wireless" → "Simsiz"), which made every run create a duplicate.
        $existing = ParameterValue::where('parameter_id', $param->id)
            ->whereHas('translations', fn ($q) => $q->where('lang', 'en')->where('name', $value))
            ->orderBy('id')
            ->first();
        if ($existing) return $existing;

        $pv = ParameterValue::create(['parameter_id' => $param->id]);
        $names = match ($key) {
            'connectivity' => ['uz' => str_replace('Wireless', 'Simsiz', $value), 'ru' => str_replace('Wireless', 'Беспроводное', $value), 'en' => $value],
            default        => ['uz' => $value, 'ru' => $this->ru($value), 'en' => $value],
        };
        foreach ($names as $lang => $name) {
            $pv->translations()->create(['lang' => $lang, 'name' => $name]);
        }

        return $pv;
    }

    private function ru(string $value): string
    {
        return str_replace(['mm/s', ' mm', 'inch'], ['мм/с', ' мм', 'дюйма'], $value);
    }

    /** Downloads factory photos, replacing seeded placeholders; real uploads are left alone. */
    private function seedPhotos(Product $product, array $urls): void
    {
        [$web, $local] = collect($urls)->partition(fn ($url) => str_starts_with($url, 'http'));
        if (!filter_var(env('SEED_DOWNLOAD_IMAGES', true), FILTER_VALIDATE_BOOL)) $web = collect();
        if ($web->isEmpty() && $local->isEmpty()) return;

        $existing = $product->photos()->get();
        $onlyPlaceholders = $existing->every(fn ($photo) => Storage::disk('public')->exists($photo->path)
            ? Storage::disk('public')->size($photo->path) <= self::PLACEHOLDER_MAX_BYTES
            : true);
        if ($existing->isNotEmpty() && !$onlyPlaceholders) return;

        // Download this product's missing photos in parallel; the CDN wants a browser-like client.
        foreach ($local as $file) {
            Storage::disk('public')->put('products/' . basename($file), file_get_contents(database_path("seeders/data/{$file}")));
        }
        $files = $web->mapWithKeys(fn ($url) => [$url => 'products/xpt-' . basename(parse_url($url, PHP_URL_PATH))]);
        $missing = $files->reject(fn ($path) => Storage::disk('public')->exists($path));
        if ($missing->isNotEmpty()) {
            $responses = Http::pool(fn ($pool) => $missing->keys()->map(fn ($url) => $pool->as($url)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; XprinterCatalogSeeder)', 'Referer' => 'https://www.xprintertech.com/'])
                ->timeout(45)->get($url))->all());
            foreach ($responses as $url => $response) {
                if ($response instanceof \Illuminate\Http\Client\Response && $response->successful()) {
                    Storage::disk('public')->put($missing[$url], $response->body());
                } else {
                    $this->command?->warn("  image failed {$product->model_number}: {$url}");
                }
            }
        }
        $paths = $files->merge($local->mapWithKeys(fn ($file) => [$file => 'products/' . basename($file)]))->filter(fn ($path) => Storage::disk('public')->exists($path))->values()->all();

        if (!$paths) return;

        foreach ($existing as $photo) {
            Storage::disk('public')->delete($photo->path);
            $photo->delete();
        }
        foreach ($paths as $i => $path) {
            $product->photos()->create(['path' => $path, 'sort_order' => $i + 1]);
        }
        $product->update(['photo' => $paths[0]]);
    }

    /** Hand-entered products that are not on the factory site move into the matching subcategory. */
    private function moveLegacyProducts(array $seenIds): void
    {
        $map = [
            'receipt-printers' => ['58 mm' => 'receipt-58mm', '80 mm' => 'receipt-80mm'],
            'label-printers'   => ['2 inch (57 mm)' => 'label-2inch', '3 inch (80 mm)' => 'label-3inch', '4 inch (108 mm)' => 'label-4inch'],
            'mobile-printers'  => ['*' => 'mobile-receipt'],
        ];

        Product::whereNotIn('id', $seenIds)
            ->whereIn('category_id', collect(array_keys($map))->map(fn ($s) => $this->categories[$s]->id))
            ->with(['category', 'parameterValues.translations', 'parameterValues.parameter.translations'])
            ->get()
            ->each(function (Product $product) use ($map) {
                $rules = $map[$product->category->slug];
                $width = $product->parameterValues
                    ->first(fn ($v) => $v->parameter?->translations->firstWhere('lang', 'uz')?->name === self::PARAMETER_NAMES['paper_width'])
                    ?->translations->firstWhere('lang', 'uz')?->name;
                $target = $rules[$width] ?? $rules['*'] ?? null;
                if ($target) {
                    $product->update(['category_id' => $this->categories[$target]->id]);
                }
            });
    }
}
