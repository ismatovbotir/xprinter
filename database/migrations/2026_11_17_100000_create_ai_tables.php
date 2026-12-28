<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row: admin switches and settings for the Claude assistant.
        Schema::create('ai_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled')->default(false);          // master switch
            $table->string('model', 64)->default('claude-haiku-5-5');
            $table->boolean('bot_telegram')->default(true);       // answer Telegram clients
            $table->boolean('bot_web')->default(true);            // answer the website chat widget
            $table->boolean('content_tools')->default(true);      // admin writing helpers
            $table->text('bot_instructions')->nullable();         // extra rules from the admin
            $table->unsignedInteger('daily_limit')->default(500); // max AI calls per day, all features
            $table->decimal('daily_budget_usd', 8, 2)->default(5);
            $table->unsignedSmallInteger('customer_daily_messages')->default(30);
            $table->timestamps();
        });

        // Every call, for the daily limit and the cost overview.
        Schema::create('ai_usages', function (Blueprint $table) {
            $table->id();
            $table->string('feature', 32)->index();               // bot_telegram, bot_web, content
            $table->string('model', 64);
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->unsignedInteger('cache_read_tokens')->default(0);
            $table->unsignedInteger('cache_write_tokens')->default(0);
            $table->boolean('ok')->default(true);
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_usages');
        Schema::dropIfExists('ai_settings');
    }
};
