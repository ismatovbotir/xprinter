<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Anonymous totals per Tashkent day (visits, sources, searches, downloads). See App\Services\DailyStats. */
    public function up(): void
    {
        Schema::create('daily_stats', function (Blueprint $table) {
            $table->id();
            $table->string('metric', 20);
            $table->string('subject', 100);
            $table->date('date');
            $table->unsignedInteger('total')->default(0);
            $table->unique(['metric', 'subject', 'date']);
            $table->index(['metric', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_stats');
    }
};
