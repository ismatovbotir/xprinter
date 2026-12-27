<?php

namespace Database\Seeders;

use App\Models\Parameter;
use Illuminate\Database\Seeder;

/**
 * The "Color" parameter with the main printer colors. Safe to run again: an existing parameter and
 * its other colors are kept. Which categories use it is decided in the admin panel (Kategoriyalar).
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

        foreach (self::COLORS as $names) {
            if (! $color->values()->whereHas('translations', $named($names['uz']))->exists()) {
                $this->translate($color->values()->create(), $names);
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
