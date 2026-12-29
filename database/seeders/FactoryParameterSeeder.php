<?php

namespace Database\Seeders;

use App\Http\Controllers\CatalogFeedController;
use App\Models\Category;
use App\Models\CategoryParameter;
use App\Models\Parameter;
use App\Models\ParameterValue;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

/**
 * Parameters read from the factory's spec sheets (products.specs): operating system, print width, 2D codes,
 * command language, paper type, battery. "Industry" is a list: models we recommend ourselves and what the factory's
 * solutions page, section names and model titles say. A model the factory says nothing about stays empty.
 *
 * Each parameter is created, linked and filled once; later the admin decides. Run it after the catalog seeders.
 */
class FactoryParameterSeeder extends Seeder
{
    private const LABELS = ['label-printers', 'linerless-printers', 'mobile-label'];

    /** [names, categories (null = all printers; children follow their parent), filter?, values with a pattern each]. */
    private const PARAMETERS = [
        'os' => [['uz' => 'Operatsion tizim', 'ru' => 'Операционная система', 'en' => 'Operating system'], null, true, [
            'Windows' => '/windows/i', 'Linux' => '/linux/i', 'macOS' => '/\bmac/i', 'Android' => '/android/i', 'iOS' => '/\bios\b/i', 'Chrome OS' => '/chrome/i',
        ]],
        'industry' => [['uz' => 'Soha', 'ru' => 'Отрасль', 'en' => 'Industry'], null, true, []],
        'print_width' => [['uz' => 'Chop etish kengligi', 'ru' => 'Ширина печати', 'en' => 'Print width'], null, false, []],
        'codes' => [['uz' => '2D kodlar', 'ru' => '2D-коды', 'en' => '2D codes'],
            ['receipt-printers', 'label-printers', 'linerless-printers', 'mobile-printers', 'cloud-printers', 'kiosk-printers'], true, [
                'QR' => '/qr[ _]?code/i', 'PDF417' => '/pdf[- ]?417/i', 'DataMatrix' => '/data? ?matrix|datmatrix/i', 'MaxiCode' => '/maxicode/i', 'Aztec' => '/aztec/i',
            ]],
        'language' => [['uz' => 'Buyruqlar tili', 'ru' => 'Язык команд', 'en' => 'Command language'],
            ['label-printers', 'linerless-printers', 'mobile-printers'], true, [
                'ESC/POS' => '~esc ?/ ?pos(?! optional)~i', 'TSPL' => '/tspl/i', 'ZPL' => '/zpl/i', 'EPL' => '/epl/i', 'DPL' => '/dpl/i', 'CPCL' => '/cpcl/i',
            ]],
        'media' => [['uz' => "Qog'oz turi", 'ru' => 'Тип бумаги', 'en' => 'Paper type'], self::LABELS, true, []],
        'battery' => [['uz' => 'Batareya', 'ru' => 'Батарея', 'en' => 'Battery'], ['mobile-printers', 'consumer-electronics'], false, []],
    ];

    /** Pattern => names. */
    private const MEDIA = [
        '/continuous|roll paper|paper roll/i' => ['uz' => 'Uzluksiz rulon', 'ru' => 'Непрерывный рулон', 'en' => 'Continuous roll'],
        '/\bgap\b/i' => ['uz' => "Oraliqli etiketka", 'ru' => 'Этикетки с зазором', 'en' => 'Gap labels'],
        '/black[ -]?(mark|label)/i' => ['uz' => 'Qora belgili', 'ru' => 'С чёрной меткой', 'en' => 'Black mark'],
        '/fan.?fold|folded/i' => ['uz' => 'Taxlangan (fan-fold)', 'ru' => 'Фальцованная (fan-fold)', 'en' => 'Fan-fold'],
    ];

    /** Solution page (App\Support\Solutions) => [names, models, whole sections]. The admin ticks others. */
    private const INDUSTRIES = [
        // Retail models: xprintertech.com/solution/retail-solution, read on 2026-12-29
        'shop' => [['uz' => "Do'kon va supermarket", 'ru' => 'Магазины и супермаркеты', 'en' => 'Shops and supermarkets'],
            ['XP-P301G', 'XP-Q303F', 'XP-Q890K', 'XP-Q809K', 'XP-420B', 'XP-P201A', 'XP-R330H', 'XP-C58IIQ', 'XP-A8', 'XP-58IIHV', 'XP-P201G', 'XP-237B', 'XP-T271U',
                'XP-T890H', 'XP-Q810K', 'XP-370B', 'XP-220B', 'XP-Q304F', 'XP-P323B', 'XP-S260M', 'XP-365B', 'XP-T454B', 'XP-V330L', 'XP-Q807K'], []],
        // The factory calls D300M, Q80K and T300L kitchen printers and names catering for V330L
        'cafe' => [['uz' => 'Kafe va restoran', 'ru' => 'Кафе и рестораны', 'en' => 'Cafes and restaurants'], ['XP-58IIH', 'XP-Q809K', 'XP-Q807K', 'XP-D300M', 'XP-Q80K', 'XP-T300L', 'XP-V330L'], []],
        'pharmacy' => [['uz' => 'Dorixona', 'ru' => 'Аптеки', 'en' => 'Pharmacies'], ['XP-Q890K', 'XP-428B', 'XP-Q807K'], []],
        // DT108B and DT427B are "waybill printers"; "label-shipping" is the factory's section
        'marketplace' => [['uz' => 'Marketpleys sotuvchilari', 'ru' => 'Продавцы маркетплейсов', 'en' => 'Marketplace sellers'], ['XP-428B', 'XP-490B', 'XP-DT108B', 'XP-DT427B'], ['label-shipping']],
        'courier' => [['uz' => 'Yetkazib berish', 'ru' => 'Доставка', 'en' => 'Delivery'], ['XP-DT108B', 'XP-DT427B', 'P442B', 'XP-P441B', 'XP-P502A', 'XP-P801A'], ['label-shipping']],
        'medical' => [['uz' => 'Klinika', 'ru' => 'Клиники', 'en' => 'Clinics'], ['XP-365B'], ['wristband-printers']],
        'warehouse' => [['uz' => 'Ombor va logistika', 'ru' => 'Склады и логистика', 'en' => 'Warehouses and logistics'], ['XP-490B', 'P442B', 'XP-P441B'], ['label-shipping', 'label-industrial']],
        'factory' => [['uz' => 'Ishlab chiqarish', 'ru' => 'Производство', 'en' => 'Manufacturing'], ['XP-490B'], ['label-industrial', 'label-rfid']],
    ];

    /** @var array<string, ParameterValue> */
    private array $values = [];

    public function run(): void
    {
        $products = Product::printers()->with(['category.parent', 'translations'])->get();
        $order = 20;

        foreach (self::PARAMETERS as $key => [$names, $roots, $filter, $patterns]) {
            $order++;
            if (Parameter::whereHas('translations', fn ($q) => $q->where('lang', 'en')->where('name', $names['en']))->exists()) {
                continue;
            }
            $this->values = [];
            $parameter = $this->translate(Parameter::create(['type' => 'string', 'is_filter' => $filter]), $names);

            $categories = Category::whereNotIn('id', Category::partIds())
                ->when($roots, fn ($q) => $q->where(fn ($q) => $q->whereIn('slug', $roots)->orWhereHas('parent', fn ($p) => $p->whereIn('slug', $roots))))->pluck('id');
            foreach ($categories as $id) {
                CategoryParameter::create(['category_id' => $id, 'parameter_id' => $parameter->id, 'sort_order' => $order, 'is_variant' => false]);
            }

            foreach (array_keys($patterns) as $name) {
                $this->value($parameter, $this->same($name));
            }
            foreach (['media' => self::MEDIA, 'industry' => array_column(self::INDUSTRIES, 0)][$key] ?? [] as $value) {
                $this->value($parameter, $value);
            }

            if ($key === 'industry') {
                foreach (self::INDUSTRIES as $solution => [$names]) {
                    $this->value($parameter, $names)->update(['solution' => $solution]);
                }
            }

            $found = [];
            foreach ($products->whereIn('category_id', $categories->all()) as $product) {
                $found[$product->id] = match ($key) {
                    'print_width' => array_map(fn ($mm) => $this->same("{$mm} mm", "{$mm} мм"), self::printWidths($product)),
                    'battery' => ($mah = self::battery($product)) ? [$this->same("{$mah} mAh", "{$mah} мА·ч")] : [],
                    'media' => array_values(array_filter(self::MEDIA, fn ($re) => (bool) preg_match($re, self::text($product, '/(media|paper) (paper )?types?$|sensor/i')), ARRAY_FILTER_USE_KEY)),
                    'industry' => self::industries($product),
                    'os' => array_map($this->same(...), self::systems($product, $patterns)),
                    'codes' => array_map($this->same(...), self::matches(self::text($product, '/./').self::features($product), $patterns)),
                    'language' => array_map($this->same(...), self::matches(self::text($product, '/emulation|command/i'), $patterns)),
                };
            }

            // Numbers in their own order, not in the order of the models.
            if (in_array($key, ['print_width', 'battery'], true)) {
                collect($found)->flatten(1)->unique('en')->sortBy(fn ($n) => (float) $n['en'])->each(fn ($n) => $this->value($parameter, $n));
            }
            foreach ($products->whereIn('id', array_keys(array_filter($found))) as $product) {
                $product->parameterValues()->syncWithoutDetaching(array_map(fn ($n) => $this->value($parameter, $n)->id, $found[$product->id]));
            }
        }

        Cache::forget('catalog.categories');
        CatalogFeedController::forget();
    }

    /** Spec names and values whose name fits the pattern. The import sometimes glued a value to its name, so names count too. */
    private static function text(Product $product, string $names): string
    {
        return collect($product->specs ?? [])->filter(fn ($v, $k) => preg_match($names, trim((string) $k)))
            ->map(fn ($v, $k) => $k.': '.(is_array($v) ? implode(', ', $v) : $v))->implode("\n");
    }

    /** The factory's feature list, kept as "• …" lines of the English description. */
    private static function features(Product $product): string
    {
        $text = (string) $product->translations->firstWhere('lang', 'en')?->description;

        return str_starts_with($text, '•') ? "\n".$text : '';
    }

    /** @return string[] */
    private static function matches(string $text, array $patterns): array
    {
        return array_keys(array_filter($patterns, fn ($re) => (bool) preg_match($re, $text)));
    }

    /**
     * What the driver supports. A phone needs a wireless or network printer, so Android and iOS
     * known only from the SDK count when the model has such an interface.
     *
     * @return string[]
     */
    private static function systems(Product $product, array $patterns): array
    {
        $found = self::matches(self::text($product, '/driver|system/i'), $patterns);
        if (preg_match('~bluetooth|\bbt\b|wi-?fi|wlan|\blan\b|ethernet~i', self::text($product, '/interface|connect|communicat/i'))) {
            $found = [...$found, ...array_intersect(self::matches(self::text($product, '/^sdk/i'), $patterns), ['Android', 'iOS'])];
        }

        return array_values(array_unique($found));
    }

    /**
     * "4.09 in./104 mm / 4.25 in./108 mm" is two versions of a model (203 and 300 dpi): both. A range or a list
     * of settings ("72mm/ 76mm/ 80mm", "48~80±0.5mm") is one printer: the widest.
     *
     * @return float[]
     */
    private static function printWidths(Product $product): array
    {
        $specs = collect($product->specs ?? [])->filter(fn ($v, $k) => is_string($v) && preg_match('/print(ing)? ?width$/i', trim((string) $k)));
        if ($specs->isEmpty()) {
            return [];
        }
        $text = preg_replace('/±\s*[\d.]+/', '', $specs->first());
        preg_match_all('/(\d+(?:\.\d+)?)\s*mm/i', $text, $m);
        $widths = array_values(array_unique(array_filter(array_map('floatval', $m[1]))));
        $versions = stripos((string) $specs->keys()->first(), 'max') !== false && ! preg_match('/~|default|max/i', $text);

        return ! $widths ? [] : ($versions ? $widths : [max($widths)]);
    }

    private static function battery(Product $product): ?int
    {
        return preg_match('/battery[^\n]*?(\d{3,5}) ?mah/i', self::text($product, '/^(?!optional).*battery/i'), $m)
            || preg_match('/mah: ?(\d{3,5})/i', self::text($product, '/^battery/i'), $m) ? (int) $m[1] : null;
    }

    /** @return array<int, array<string, string>> */
    private static function industries(Product $product): array
    {
        $models = array_map('trim', explode('/', $product->model_number));

        return array_values(array_map(fn ($i) => $i[0], array_filter(self::INDUSTRIES, fn ($i) => array_intersect($models, $i[1]) || in_array($product->category?->slug, $i[2], true))));
    }

    /** @return array<string, string> */
    private function same(string $name, ?string $ru = null): array
    {
        return ['uz' => $name, 'ru' => $ru ?? $name, 'en' => $name];
    }

    private function value(Parameter $parameter, array $names): ParameterValue
    {
        return $this->values[$names['en']] ??= $this->translate($parameter->values()->create(), $names);
    }

    private function translate($model, array $names)
    {
        foreach ($names as $lang => $name) {
            $model->translations()->create(['lang' => $lang, 'name' => $name]);
        }

        return $model;
    }
}
