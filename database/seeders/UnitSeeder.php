<?php

namespace Database\Seeders;

use App\Models\Unit;
use Illuminate\Database\Seeder;

/** Box and pallet; the admin adds others in /admin/units. Safe to run again: renamed units keep their names. */
class UnitSeeder extends Seeder
{
    private const UNITS = [
        'box' => ['uz' => 'Quti', 'ru' => 'Коробка', 'en' => 'Box'],
        'pallet' => ['uz' => 'Palet', 'ru' => 'Паллета', 'en' => 'Pallet'],
    ];

    public function run(): void
    {
        foreach (self::UNITS as $code => $names) {
            $unit = Unit::firstOrCreate(['code' => $code]);
            foreach ($names as $lang => $name) {
                $unit->translations()->firstOrCreate(['lang' => $lang], ['name' => $name]);
            }
        }
    }
}
