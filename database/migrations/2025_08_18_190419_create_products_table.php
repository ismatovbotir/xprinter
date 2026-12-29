<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained();
            $table->string('slug')->unique();
            $table->string('model_number');
            $table->boolean('is_published')->default(false)->index();   // only the super admin publishes
            // For the super admin's report only: offers below this buyer price in UZS (VAT included for VAT payers).
            $table->unsignedInteger('min_price')->nullable();
            $table->string('photo')->nullable();
            $table->string('video_url')->nullable();
            $table->string('source_url')->nullable();
            $table->json('specs')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
