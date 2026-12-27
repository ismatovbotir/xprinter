<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** The public terms page still promised one free month; "Resolution" is "Tiniqlik" in Uzbek. */
return new class extends Migration
{
    private const TERMS = [
        'Birinchi oy bepul' => 'Birinchi 3 oy bepul',
        'Первый месяц бесплатно' => 'Первые 3 месяца бесплатно',
        'First month free' => 'First 3 months free',
    ];

    public function up(): void
    {
        foreach (DB::table('ui_translations')->where(['group' => 'terms', 'key' => 'join_text'])->get(['id', 'value']) as $row) {
            DB::table('ui_translations')->where('id', $row->id)->update(['value' => strtr($row->value, self::TERMS)]);
        }

        $resolution = DB::table('parameter_translations')->where('lang', 'en')->where('name', 'Resolution')->pluck('parameter_id');
        DB::table('parameter_translations')->whereIn('parameter_id', $resolution)->where('lang', 'uz')->update(['name' => 'Tiniqlik']);

        $descriptions = DB::table('product_translations')->where('lang', 'uz')->where('description', 'like', '%ruxsat%dpi%')->get(['id', 'description']);
        foreach ($descriptions as $row) {
            DB::table('product_translations')->where('id', $row->id)
                ->update(['description' => preg_replace('/\bruxsat (\d+ dpi)/', 'tiniqlik $1', $row->description)]);
        }

        Cache::forget('ui_translations');
    }

    public function down(): void
    {
        // Text corrections only.
    }
};
