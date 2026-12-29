<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Spare parts and accessories linked to the printers they fit, and packing units of every product. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_fits', function (Blueprint $table) {
            $table->foreignId('part_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('printer_id')->constrained('products')->cascadeOnDelete();
            $table->primary(['part_id', 'printer_id']);
        });

        // The piece is the main unit of every product and is not in this list.
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();   // product_units.unit; never changes
            $table->timestamps();
        });

        Schema::create('unit_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->constrained()->cascadeOnDelete();
            $table->enum('lang', ['uz', 'ru', 'en']);
            $table->string('name', 50);
            $table->timestamps();
            $table->unique(['unit_id', 'lang']);
        });

        // The main unit is always the piece; a row says how many pieces one box or pallet holds.
        Schema::create('product_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('unit', 10);   // units.code
            $table->unsignedInteger('quantity');
            $table->timestamps();
            $table->unique(['product_id', 'unit']);
        });

        // Net prices for one whole unit, in the currency of the listing.
        Schema::create('unit_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_unit_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('retail');
            $table->unsignedBigInteger('wholesale')->nullable();
            $table->timestamps();
            $table->unique(['company_product_id', 'product_unit_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('unit_prices');
        Schema::dropIfExists('product_units');
        Schema::dropIfExists('unit_translations');
        Schema::dropIfExists('units');
        Schema::dropIfExists('product_fits');
    }
};
