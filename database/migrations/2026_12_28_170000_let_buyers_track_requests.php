<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The buyer follows a request on a private page (token in the link) and gets the dealer's answer there and in Telegram. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['leads', 'service_requests'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('token', 40)->nullable()->unique();   // null = made before this page existed
                $table->string('lang', 2)->default('uz');
                $table->string('telegram_chat_id', 32)->nullable();
                $table->text('reply')->nullable();
                $table->timestamp('replied_at')->nullable();
            });
        }

        Schema::table('leads', function (Blueprint $table) {
            $table->timestamp('reminded_at')->nullable();    // the dealer was reminded
            $table->timestamp('nudged_at')->nullable();      // the buyer was told that nobody answered
            $table->timestamp('passed_on_at')->nullable();   // the buyer sent the request to other dealers
        });
    }

    public function down(): void
    {
        Schema::table('leads', fn (Blueprint $table) => $table->dropColumn(['reminded_at', 'nudged_at', 'passed_on_at']));

        foreach (['leads', 'service_requests'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropUnique(['token']));
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn(['token', 'lang', 'telegram_chat_id', 'reply', 'replied_at']));
        }
    }
};
