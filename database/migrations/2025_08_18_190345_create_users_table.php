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
        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('last_name')->nullable();
            $table->enum('role', ['admin', 'producer', 'owner', 'user', 'client'])->default('owner');
            $table->foreignUuid('company_id')->nullable()->constrained();
            // Capabilities inside a dealer company for role = user.
            // null = legacy "everything" (owners always have everything).
            $table->json('permissions')->nullable();
            $table->json('ui_state')->nullable();
            $table->string('lang')->default('uz');
            $table->string('email')->unique();
            $table->string('phone')->nullable();
            $table->string('telegram_chat_id')->nullable();
            $table->boolean('daily_report')->default(true);
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            // TOTP two-factor auth (encrypted at rest via model cast)
            $table->text('two_factor_secret')->nullable();
            $table->timestamp('two_factor_confirmed_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignUuid('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
