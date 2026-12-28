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

        // The main unit is always the piece; a row says how many pieces one box or pallet holds.
        Schema::create('product_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('unit', 10);
            $table->unsignedInteger('quantity');
            $table->timestamps();
            $table->unique(['product_id', 'unit']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_units');
        Schema::dropIfExists('product_fits');
    }
};
