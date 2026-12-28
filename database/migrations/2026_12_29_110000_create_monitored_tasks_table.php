<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One row per background task (cron command, Telegram sending): its last run, not a history.
        Schema::create('monitored_tasks', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamp('seen_at')->nullable();      // cron reached it: it ran or had a reason to skip
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ok_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->decimal('seconds', 8, 2)->nullable();
            $table->string('error', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('monitored_tasks');
    }
};
