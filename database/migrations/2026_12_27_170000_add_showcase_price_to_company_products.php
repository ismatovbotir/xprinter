<?php

use App\Models\CompanyProduct;
use App\Services\Pricing;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The price buyers see, in sum: stored so it changes only when something it depends on changes. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_products', function (Blueprint $table) {
            $table->unsignedBigInteger('showcase_price')->nullable();
        });

        Pricing::refreshShowcase(CompanyProduct::query());
    }

    public function down(): void
    {
        Schema::table('company_products', fn (Blueprint $table) => $table->dropColumn('showcase_price'));
    }
};
