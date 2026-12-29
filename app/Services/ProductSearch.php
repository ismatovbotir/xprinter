<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Str;

/**
 * Finds models the way people type them: "XP365B", "xp 365", "xprinter xp-365b", "чековый принтер".
 * Runs in PHP, not in LIKE: the catalog is a few hundred models, and both databases then behave the same.
 */
class ProductSearch
{
    /** Said about every model, so they narrow nothing. */
    private const NOISE = ['xprinter', 'икспринтер', 'thermal', 'термо', 'termo', 'для', 'for', 'uchun', 'купить', 'buy', 'sotib', 'olish', 'цена', 'price', 'narx', 'narxi'];

    /** Model codes typed on a Russian keyboard: "ХР-365В". */
    private const CYRILLIC_CODE = ['а' => 'a', 'б' => 'b', 'в' => 'b', 'к' => 'k', 'м' => 'm', 'н' => 'h', 'р' => 'p', 'п' => 'p', 'с' => 'c', 'т' => 't', 'х' => 'x', 'е' => 'e', 'о' => 'o', 'д' => 'd', 'л' => 'l'];

    /** @return array<int, int>|null ids of the found models; null when the words name no particular model ("xprinter") */
    public static function ids(string $term, bool $publishedOnly = true): ?array
    {
        $all = self::words($term);
        $words = array_values(array_diff(array_map(fn ($w) => preg_replace('/^(термо|termo|thermo)(?=принтер|printer)/u', '', $w), $all), self::NOISE));
        if (! $all) {
            return [];
        }
        if (! $words) {
            return null;
        }

        $products = Product::query()->when($publishedOnly, fn ($q) => $q->published())
            ->with(['translations:id,product_id,name', 'category.translations', 'category.parent.translations'])
            ->get(['id', 'model_number', 'category_id'])
            ->map(function (Product $p) {
                $text = $p->translations->pluck('name')
                    ->concat($p->category?->translations->pluck('name') ?? [])
                    ->concat($p->category?->parent?->translations->pluck('name') ?? [])->push($p->model_number)->implode(' ');

                return ['id' => $p->id, 'code' => self::squash($p->model_number), 'words' => self::words($text), 'text' => self::squash($text)];
            });

        // The whole request is a model number, however it is split or dashed.
        $code = self::code(implode('', $words));
        $exact = $products->filter(fn ($p) => str_contains($p['code'], $code))->pluck('id');
        if ($exact->isNotEmpty() && preg_match('/\d/', $code)) {
            return $exact->all();
        }

        return $products->filter(fn ($p) => collect($words)->every(fn ($w) => self::has($p, $w)))->pluck('id')
            ->merge($exact)->unique()->values()->all();
    }

    private static function has(array $product, string $word): bool
    {
        if (str_contains($product['code'], self::code($word))) {
            return true;
        }
        if (preg_match('/\d/', $word)) {
            return str_contains($product['text'], $word);   // "80mm" and "80 mm"
        }

        $length = mb_strlen($word);
        foreach ($product['words'] as $have) {
            if (str_starts_with($have, $word)) {
                return true;
            }
            // Other endings of the same word: чековый / чеков, printer / printerlar.
            $same = self::commonPrefix($have, $word);
            if ($same >= 4 && $same >= $length - 4 && $same >= $length * 0.6) {
                return true;
            }
        }

        return false;
    }

    /** @return array<int, string> */
    private static function words(string $text): array
    {
        $text = str_replace(['ё', "'", '’', '‘', 'ʻ', 'ʼ', '`'], ['е', '', '', '', '', '', ''], Str::lower($text));

        return preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    }

    private static function squash(string $text): string
    {
        return implode('', self::words($text));
    }

    private static function code(string $word): string
    {
        return preg_match('/\d/', $word) || mb_strlen($word) <= 2 ? strtr($word, self::CYRILLIC_CODE) : $word;
    }

    private static function commonPrefix(string $a, string $b): int
    {
        $max = min(mb_strlen($a), mb_strlen($b));
        for ($i = 0; $i < $max && mb_substr($a, $i, 1) === mb_substr($b, $i, 1); $i++);

        return $i;
    }
}
