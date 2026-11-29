<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The Anthropic key lives only in .env (ANTHROPIC_API_KEY), never in the database. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_settings', fn (Blueprint $table) => $table->dropColumn('api_key'));
    }

    public function down(): void
    {
        Schema::table('ai_settings', fn (Blueprint $table) => $table->text('api_key')->nullable());
    }
};
