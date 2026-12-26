<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            // What the owner declared; the effective vat_status is set only by an admin.
            $table->string('vat_claimed', 10)->nullable()->after('vat_status');
            // Snapshot from hippo.uz at sign-up, for the admin to compare with.
            $table->json('registry_data')->nullable()->after('vat_claimed');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('daily_report')->default(true)->after('telegram_chat_id');
        });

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
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('daily_report'));
        Schema::table('companies', fn (Blueprint $table) => $table->dropColumn(['vat_claimed', 'registry_data']));
    }
};
