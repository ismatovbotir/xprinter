<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catalog master data:
 *  - categories become a tree (parent_id) with manual ordering;
 *  - a product keeps one primary category (products.category_id) and can be
 *    listed in more categories (category_product), like the factory site does;
 *  - products keep the manufacturer's source page, video and full spec sheet.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->foreignId('parent_id')->nullable()->after('id')->constrained('categories')->nullOnDelete();
            $table->unsignedSmallInteger('sort_order')->default(0)->after('slug');
        });

        Schema::create('category_product', function (Blueprint $table) {
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->primary(['category_id', 'product_id']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('video_url')->nullable()->after('photo');
            $table->string('source_url')->nullable()->after('video_url');
            $table->json('specs')->nullable()->after('source_url');
        });
    }

    public function down(): void
    {
        Schema::table('products', fn (Blueprint $table) => $table->dropColumn(['video_url', 'source_url', 'specs']));
        Schema::dropIfExists('category_product');
        Schema::table('categories', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_id');
            $table->dropColumn('sort_order');
        });
    }
};
