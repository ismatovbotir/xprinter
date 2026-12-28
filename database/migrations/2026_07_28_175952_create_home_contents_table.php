<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('home_contents', function (Blueprint $table) {
            $table->id();
            $table->string('hero_tag')->nullable();
            $table->string('hero_line1')->nullable();
            $table->string('hero_line2')->nullable();
            $table->string('hero_line3')->nullable();
            $table->text('hero_subtitle')->nullable();
            $table->json('hero_badges')->nullable();
            $table->json('stats')->nullable();
            $table->string('about_tag')->nullable();
            $table->string('about_title')->nullable();
            $table->string('about_subtitle')->nullable();
            $table->json('about_cards')->nullable();
            $table->json('hero_products')->nullable();     // [product_id, …] — hero carousel, in order
            $table->json('scenario_products')->nullable(); // {"shop": [ids], "cafe": [ids], …}
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('home_contents');
    }
};
