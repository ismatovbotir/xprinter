<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Analytics IDs now live in .env (config/services.php: google, yandex). */
return new class extends Migration
{
    public function up(): void
    {
        $row = DB::table('site_settings')->first();

        // Don't silently lose a live counter: it must be copied to .env first.
        foreach ([
            'google_analytics_id' => ['GOOGLE_ANALYTICS_ID', 'services.google.analytics_id'],
            'yandex_metrica_id'   => ['YANDEX_METRICA_ID', 'services.yandex.metrica_id'],
        ] as $column => [$env, $config]) {
            if (!empty($row?->{$column}) && !config($config)) {
                throw new RuntimeException("Add {$env}={$row->{$column}} to .env (then run php artisan config:clear) before running this migration.");
            }
        }

        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn(['google_analytics_id', 'yandex_metrica_id']);
        });

        Cache::forget('site_settings');
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->string('google_analytics_id')->nullable();
            $table->string('yandex_metrica_id')->nullable();
        });

        Cache::forget('site_settings');
    }
};
