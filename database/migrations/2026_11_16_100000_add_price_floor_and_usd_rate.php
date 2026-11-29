<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Price floor per model: minimum buyer-facing retail price in UZS (VAT included for VAT payers).
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('min_price')->nullable()->after('model_number');
        });

        // Platform USD → UZS rate, used to show USD-priced offers in sum.
        Schema::table('site_settings', function (Blueprint $table) {
            $table->unsignedInteger('usd_rate')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn('min_price'));
        Schema::table('site_settings', fn (Blueprint $table) => $table->dropColumn('usd_rate'));
    }
};
