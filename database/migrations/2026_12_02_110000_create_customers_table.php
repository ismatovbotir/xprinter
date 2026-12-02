<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Buyers who left contacts in the site chat or the Telegram bot (one row per phone).
 * The browser keeps only an opaque token in a cookie; contacts stay here.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('first_name', 100);
            $table->string('last_name', 100)->nullable();
            $table->string('phone', 20)->unique();
            $table->foreignId('country_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('region_id')->nullable()->constrained()->nullOnDelete();
            $table->string('lang', 2)->default('uz');
            $table->string('source', 20)->default('web'); // web | telegram
            $table->string('token_hash', 64)->nullable()->unique();
            $table->string('telegram_chat_id', 32)->nullable()->index();
            $table->boolean('phone_verified')->default(false); // true when shared from Telegram
            $table->unsignedInteger('messages_count')->default(0);
            $table->timestamp('consent_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
            $table->index(['region_id', 'created_at']);
        });

        Schema::table('ai_settings', function (Blueprint $table) {
            $table->decimal('daily_budget_usd', 8, 2)->default(5)->after('daily_limit');
            $table->unsignedSmallInteger('customer_daily_messages')->default(30)->after('daily_budget_usd');
        });
    }

    public function down(): void
    {
        Schema::table('ai_settings', function (Blueprint $table) {
            $table->dropColumn(['daily_budget_usd', 'customer_daily_messages']);
        });
        Schema::dropIfExists('customers');
    }
};
