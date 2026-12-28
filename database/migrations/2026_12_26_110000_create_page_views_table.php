<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per page per Tashkent day: product pages (products.id) and dealer pages (companies.id).
        Schema::create('page_views', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10);
            $table->string('subject_id', 36);
            $table->date('date');
            $table->unsignedInteger('views')->default(0);
            $table->unique(['type', 'subject_id', 'date']);
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_views');
    }
};
