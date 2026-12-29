<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\CategoryParameter;
use App\Models\Parameter;
use Illuminate\Database\Seeder;

/**
 * Tags a dealer ticks on its listing (is_tag + is_variant): they never make a separate product, version or price.
 * Color is for every printer category, the 58/80 paper adjuster (a plastic plate in the box) for 80 mm receipt printers.
 * Safe to run again: existing parameters and their other values are kept, and a parameter is linked
 * to categories only the first time, later the admin decides in Kategoriyalar.
 */
class TagSeeder extends Seeder
{
    /** categories: null = every printer category. */
    private const TAGS = [
        [
            'name'       => ['uz' => 'Rang', 'ru' => 'Цвет', 'en' => 'Color'],
            'values'     => [
                ['uz' => 'Oq', 'ru' => 'Белый', 'en' => 'White'],
                ['uz' => 'Kulrang', 'ru' => 'Серый', 'en' => 'Grey'],
                ['uz' => 'Qora', 'ru' => 'Чёрный', 'en' => 'Black'],
            ],
            'categories' => null,
        ],
        [
            'name'       => ['uz' => "Qog'oz moslagichi", 'ru' => 'Адаптер бумаги', 'en' => 'Paper adjuster'],
            'values'     => [['uz' => '58/80 mm', 'ru' => '58/80 мм', 'en' => '58/80 mm']],
            'categories' => ['receipt-80mm'],
        ],
    ];

    public function run(): void
    {
        $named = fn (string $name) => fn ($q) => $q->where('lang', 'uz')->where('name', $name);

        foreach (self::TAGS as $i => $tag) {
            $parameter = Parameter::whereHas('translations', $named($tag['name']['uz']))->first()
                ?? $this->translate(Parameter::create(['type' => 'string']), $tag['name']);

            $parameter->update(['is_tag' => true]);

            foreach ($tag['values'] as $names) {
                if (! $parameter->values()->whereHas('translations', $named($names['uz']))->exists()) {
                    $this->translate($parameter->values()->create(), $names);
                }
            }

            if (! CategoryParameter::where('parameter_id', $parameter->id)->exists()) {
                $categories = $tag['categories'] ? Category::whereIn('slug', $tag['categories']) : Category::whereNotIn('id', Category::partIds());
                foreach ($categories->pluck('id') as $id) {
                    CategoryParameter::create(['category_id' => $id, 'parameter_id' => $parameter->id, 'sort_order' => 50 + $i, 'is_variant' => true]);
                }
            }
        }
    }

    private function translate($model, array $names)
    {
        foreach ($names as $lang => $name) {
            $model->translations()->create(['lang' => $lang, 'name' => $name]);
        }

        return $model;
    }
}
