<?php

namespace App\Support;

use App\Models\Product;
use App\Models\SiteSetting;
use App\Services\Pricing;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** Titles, descriptions and schema.org data for search engines and AI assistants. States only what the page shows. */
class Seo
{
    public static function json(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
    }

    public const LANGS = ['uz', 'ru', 'en'];

    /** Public pages that search engines may show in each language: Uzbek at the plain address, the others with ?lang=. */
    private const TRANSLATED = ['home', 'catalog', 'catalog.category', 'products.show', 'solutions.*', 'about', 'contact', 'partners.*',
        'support.index', 'support.service', 'support.show', 'support.type', 'support.drivers.index', 'support.drivers.show'];

    public static function isTranslated(): bool
    {
        return request()->isMethod('GET') && request()->routeIs(self::TRANSLATED);
    }

    /** The page in the language shown, without filters and sorting; pages 2, 3… of a list are pages of their own. */
    public static function canonical(?string $lang = null): string
    {
        $page = request()->query('page');
        $query = is_string($page) && ctype_digit($page) && (int) $page > 1 ? ['page' => (int) $page] : [];

        return self::localized(url()->current(), self::isTranslated() ? $lang ?? app()->getLocale() : 'uz', $query);
    }

    /** Address of a public page in a language. */
    public static function localized(string $url, string $lang, array $query = []): string
    {
        $query = ($lang === 'uz' ? [] : ['lang' => $lang]) + $query;

        return $url.($query ? '?'.http_build_query($query) : '');
    }

    public static function site(SiteSetting $settings): array
    {
        return self::filled([
            '@context' => 'https://schema.org',
            '@type' => 'LocalBusiness',
            '@id' => url('/').'#business',
            'name' => 'Xprinter.uz',
            'description' => __('meta.site'),
            'url' => url('/'),
            'telephone' => $settings->phone,
            'email' => $settings->email ?: 'info@xprinter.uz',
            'logo' => url('/images/logo.png'),
            'image' => url('/images/og-default.jpg'),
            'currenciesAccepted' => 'UZS',
            'areaServed' => ['@type' => 'Country', 'name' => 'Uzbekistan'],
            'address' => array_filter([
                '@type' => 'PostalAddress',
                'addressCountry' => 'UZ',
                'addressLocality' => 'Toshkent',
                'streetAddress' => $settings->address,
            ]),
            'openingHoursSpecification' => [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => $settings->work_days_schema ?: ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'],
                'opens' => $settings->work_time_from ?: '09:00',
                'closes' => $settings->work_time_to ?: '18:00',
            ],
            'sameAs' => [$settings->telegram_url ?: 'https://t.me/xprinter_admin_bot'],
        ]);
    }

    /** Lowest price among the dealers who have it now, or null. */
    public static function priceFrom(Collection $offers): ?int
    {
        return $offers->where('available', true)->pluck('price')->filter()->min();
    }

    public static function productTitle(Product $product, string $name, Collection $offers): string
    {
        $from = self::priceFrom($offers);

        return $from ? __('meta.product_title_price', ['name' => $name, 'price' => Pricing::format($from)]) : $name;
    }

    /** What makes people click first: price, number of dealers, delivery, warranty; then the text of the model. */
    public static function productDescription(Product $product, ?string $text, Collection $offers): string
    {
        $text = Str::squish(strip_tags((string) $text));
        $from = self::priceFrom($offers);

        if ($from) {
            $text = __($product->isPart() ? 'meta.part_offer' : 'meta.product_offer', [
                'model' => $product->model_number,
                'price' => Pricing::format($from),
                'count' => $offers->where('available', true)->unique(fn ($o) => $o['company']->id)->count(),
            ]).' '.$text;
        }

        return Str::limit(trim($text) ?: ($product->isPart()
            ? "{$product->model_number} — ".__('parts.seo')
            : __('meta.product', ['model' => $product->model_number])), 160);
    }

    /**
     * @param  Collection  $offers  Pricing::offersFor()
     * @param  array<int, array{0: string, 1: string}>  $properties  characteristics shown on the page
     */
    public static function product(Product $product, string $name, ?string $description, ?string $category, Collection $offers, array $properties, Collection $fits): array
    {
        $priced = $offers->where('available', true)->filter(fn ($o) => $o['price']);

        return self::filled([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            '@id' => url()->current().'#product',
            'name' => $name,
            'description' => $description ? strip_tags($description) : null,
            'model' => $product->model_number,
            'sku' => $product->model_number,
            'mpn' => $product->model_number,
            'category' => $category,
            'image' => $product->photos->map(fn ($p) => url($p->url))->values()->all(),
            'url' => self::canonical(),
            'brand' => ['@type' => 'Brand', 'name' => 'Xprinter'],
            'manufacturer' => ['@type' => 'Organization', 'name' => 'Xprinter Group', 'url' => 'https://www.xprintertech.com'],
            'additionalProperty' => array_map(fn ($row) => ['@type' => 'PropertyValue', 'name' => $row[0], 'value' => $row[1]], $properties),
            'isAccessoryOrSparePartFor' => $fits->map(fn ($p) => [
                '@type' => 'Product', 'name' => 'Xprinter '.$p->model_number, 'url' => route('products.show', [$p->category->slug, $p->slug]),
            ])->values()->all(),
            // Without a price there is nothing to offer: an empty offer is an error for Google.
            'offers' => $priced->isEmpty() ? null : [
                '@type' => 'AggregateOffer',
                'priceCurrency' => 'UZS',
                'lowPrice' => $priced->min('price'),
                'highPrice' => $priced->max('price'),
                'offerCount' => $priced->count(),
                'availability' => 'https://schema.org/InStock',
                'url' => self::canonical().'#offers',
                'offers' => $priced->map(fn ($o) => ($o['version'] ? ['name' => "{$name}, {$o['version']}"] : []) + [
                    '@type' => 'Offer',
                    'price' => $o['price'],
                    'priceCurrency' => 'UZS',
                    'availability' => 'https://schema.org/InStock',
                    'itemCondition' => 'https://schema.org/NewCondition',
                    'areaServed' => ['@type' => 'Country', 'name' => 'Uzbekistan'],
                    'seller' => ['@type' => 'Organization', 'name' => $o['company']->displayName(), 'url' => route('partners.show', $o['company']->slug)],
                ])->values()->all(),
            ],
        ]);
    }

    private static function filled(array $data): array
    {
        return array_filter($data, fn ($v) => $v !== null && $v !== '' && $v !== []);
    }
}
