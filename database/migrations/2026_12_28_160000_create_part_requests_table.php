<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A spare part or accessory suggested by a dealer or the producer. Kept apart from products, so nothing
 * unchecked can reach the catalog; an admin turns it into a product.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('part_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('company_id')->nullable()->constrained()->cascadeOnDelete();   // null = from the producer
            $table->foreignUuid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('article', 100)->nullable();
            $table->text('note')->nullable();
            $table->string('photo');
            $table->json('printer_ids');
            $table->string('currency', 3)->nullable();
            $table->unsignedBigInteger('price_retail')->nullable();
            $table->unsignedBigInteger('price_wholesale')->nullable();
            $table->unsignedInteger('quantity')->nullable();
            $table->string('status', 10)->default('pending')->index();   // pending / approved / rejected
            $table->string('reason', 500)->nullable();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('part_requests');
    }
};
