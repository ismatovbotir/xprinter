<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A failed MySQL run leaves earlier tables behind (DDL is not transactional); clear them before retrying.
        Schema::dropIfExists('company_agreements');
        Schema::dropIfExists('partner_term_translations');
        Schema::dropIfExists('partner_terms');

        // Versioned partnership terms. A published version is never edited: changes go into a new version.
        Schema::create('partner_terms', function (Blueprint $table) {
            $table->id();
            $table->string('version', 20)->unique();
            $table->enum('status', ['draft', 'published'])->default('draft');
            $table->string('changes', 1000)->nullable(); // what changed vs the previous version, shown to dealers
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('partner_term_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_term_id')->constrained()->cascadeOnDelete();
            $table->enum('lang', ['uz', 'ru', 'en']);
            $table->string('title');
            $table->longText('body');
            $table->unique(['partner_term_id', 'lang']);
            $table->timestamps();
        });

        // Who accepted which version, when and from where: the legal record.
        Schema::create('company_agreements', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('partner_term_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('accepted_at');
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->unique(['company_id', 'partner_term_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_agreements');
        Schema::dropIfExists('partner_term_translations');
        Schema::dropIfExists('partner_terms');
    }
};
