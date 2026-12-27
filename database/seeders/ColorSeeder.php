<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\CategoryParameter;
use App\Models\Parameter;
use Illuminate\Database\Seeder;

/**
 * The "Color" parameter with the main printer colors. Safe to run again: an existing parameter and
 * its other colors are kept. The dealer ticks the colors it has (is_variant), so the parameter is
 * linked to every printer category — only the first time, later the admin decides in Kategoriyalar.
 */
class ColorSeeder extends Seeder
{
    private const NAME = ['uz' => 'Rang', 'ru' => 'Цвет', 'en' => 'Color'];

    private const COLORS = [
        ['uz' => 'Oq', 'ru' => 'Белый', 'en' => 'White'],
        ['uz' => 'Kulrang', 'ru' => 'Серый', 'en' => 'Grey'],
        ['uz' => 'Qora', 'ru' => 'Чёрный', 'en' => 'Black'],
    ];

    public function run(): void
    {
        $named = fn (string $name) => fn ($q) => $q->where('lang', 'uz')->where('name', $name);

        $color = Parameter::whereHas('translations', $named(self::NAME['uz']))->first()
            ?? $this->translate(Parameter::create(['type' => 'string']), self::NAME);

        $color->update(['is_tag' => true]);   // a tag on the listing, not a separate product

        foreach (self::COLORS as $names) {
            if (! $color->values()->whereHas('translations', $named($names['uz']))->exists()) {
                $this->translate($color->values()->create(), $names);
            }
        }

        if (! CategoryParameter::where('parameter_id', $color->id)->exists()) {
            foreach (Category::whereNotIn('id', Category::partIds())->pluck('id') as $id) {
                CategoryParameter::create(['category_id' => $id, 'parameter_id' => $color->id, 'sort_order' => 50, 'is_variant' => true]);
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
