<?php

use App\Http\Controllers\CatalogFeedController;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The factory catalog import also picked up the site's two header logos (white and blue)
 * as photos of every product. The image files stay on disk; only the gallery rows go.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('product_photos')->whereIn('path', [
            'products/xpt-e058baaf-06b0-4e4a-9d71-3497f6fd4a2c.webp',
            'products/xpt-3685e7d0-8f5f-4030-ab5a-ebf2c513d4dd.webp',
        ])->delete();

        CatalogFeedController::forget();
        Cache::forget('catalog.categories');
    }

    public function down(): void
    {
        // Nothing to restore: these were never product photos.
    }
};
