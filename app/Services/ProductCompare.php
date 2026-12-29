<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Collection;

/** Technical comparison (/compare): models of one root category side by side, up to MAX in each. */
class ProductCompare
{
    public const MAX = 4;

    /** Factory rows that repeat a parameter of the category, by their key in lang/ru/datasheet.php. */
    private const SAME_AS_PARAMETER = ['resolution', 'interface', 'max_print_speed', 'paper_width', 'auto_cutter', 'print_width', 'max_print_width'];

    /** @var array<string, array<string, string>> */
    private static array $terms = [];

    public static function rootOf(Product $product): Category
    {
        return $product->category->parent ?? $product->category;
    }

    /**
     * Published printers from "slug,slug,…" by root category, in the given order.
     *
     * @param  string[]  $slugs
     * @return Collection<string, array{category: Category, products: Collection<int, Product>}>
     */
    public static function groups(array $slugs): Collection
    {
        $slugs = array_slice(array_values(array_unique($slugs)), 0, 40);
        if (! $slugs) {
            return collect();
        }

        return Product::published()->printers()->whereIn('slug', $slugs)->with([
            'translations', 'leaflets', 'category.translations', 'category.parent.translations',
            'category.parameters', 'parameterValues.parameter.translations', 'parameterValues.translations',
        ])->get()
            ->sortBy(fn (Product $p) => array_search($p->slug, $slugs, true))
            ->groupBy(fn (Product $p) => self::rootOf($p)->slug)
            ->map(fn (Collection $products) => [
                'category' => self::rootOf($products->first()),
                'products' => $products->take(self::MAX)->values(),
            ]);
    }

    /**
     * Rows of the table: first the category's parameters, then factory specs that at least two of the models have.
     * A row "differs" when the known values are not the same, and is "same" only when every model has the same value.
     *
     * @param  Collection<int, Product>  $products
     * @return array<int, array{title: string, rows: array<int, array{name: string, parameter: mixed, values: array<int, ?string>, differs: bool, same: bool}>}>
     */
    public static function sections(Collection $products): array
    {
        $lang = app()->getLocale();
        $rows = [];
        foreach ($products as $i => $product) {
            foreach ($product->parameterRows() as $row) {
                $id = $row['parameter']->id;
                $rows[$id] ??= ['name' => $row['parameter']->name(), 'parameter' => $row['parameter'], 'sort' => $row['sort'], 'values' => []];
                $rows[$id]['values'][$i] = $row['values']
                    ->map(fn ($v) => ($v->translations->firstWhere('lang', $lang) ?? $v->translations->firstWhere('lang', 'uz'))?->name)
                    ->filter()->implode(', ');
            }
        }
        $sections = $rows ? [['title' => __('compare.main'), 'rows' => collect($rows)->sortBy('sort')->values()->all()]] : [];

        $factory = [];
        foreach ($products as $i => $product) {
            foreach (ProductDatasheet::specSections($product, $lang) as $section) {
                foreach ($section['rows'] as [$name, $value]) {
                    $key = self::key($name, $lang);
                    if ($value === '' || in_array($key, array_map(fn ($k) => self::terms('ru')[$k], self::SAME_AS_PARAMETER), true)) {
                        continue;
                    }
                    $factory[$key] ??= ['name' => $name, 'title' => $section['title'], 'parameter' => null, 'values' => []];
                    $had = $factory[$key]['values'][$i] ?? null;
                    $factory[$key]['values'][$i] = $had === null || $had === $value ? $value : "{$had}; {$value}";
                }
            }
        }
        foreach (collect($factory)->filter(fn ($r) => count($r['values']) > 1)->groupBy('title') as $title => $group) {
            $sections[] = ['title' => $title, 'rows' => $group->all()];
        }

        return array_map(fn ($s) => ['title' => $s['title'], 'rows' => array_map(fn ($r) => self::finish($r, $products->count()), $s['rows'])], $sections);
    }

    private static function finish(array $row, int $count): array
    {
        $values = array_map(fn ($i) => ($row['values'][$i] ?? '') === '' ? null : $row['values'][$i], range(0, $count - 1));
        $known = array_filter($values, fn ($v) => $v !== null);
        $different = count(array_unique(array_map(fn ($v) => preg_replace('~[\s,;/]+|(?<!\d)\.|\.(?!\d)~u', '', mb_strtolower($v)), $known))) > 1;

        return ['name' => $row['name'], 'parameter' => $row['parameter'], 'values' => $values,
            'differs' => $different, 'same' => $count > 1 && ! $different && count($known) === $count];
    }

    /** The factory calls one thing by several names ("Dimension", "Dimensions"); our Russian term joins them. */
    private static function key(string $name, string $lang): string
    {
        $slug = str($name)->replace('.', ' ')->slug('_')->value();
        if ($lang !== 'en') {
            $slug = array_search($name, self::terms($lang), true) ?: $slug;
        }

        return self::terms('ru')[$slug] ?? $slug;
    }

    /** @return array<string, string> */
    private static function terms(string $lang): array
    {
        return self::$terms[$lang] ??= __('datasheet.terms', [], $lang);
    }
}
