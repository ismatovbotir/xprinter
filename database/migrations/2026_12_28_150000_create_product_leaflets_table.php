<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** PDF leaflet texts written by the admin, per language. An empty field is filled from the product card. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_leaflets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('lang', 2);
            $table->text('description')->nullable();
            $table->text('features')->nullable();
            $table->text('specs')->nullable();
            $table->timestamps();
            $table->unique(['product_id', 'lang']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_leaflets');
    }
};
