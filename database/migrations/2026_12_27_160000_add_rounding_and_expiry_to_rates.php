<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A company's own USD rate: one row per company, valid for 3 days after each save. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rates', function (Blueprint $table) {
            $table->unsignedInteger('round_to')->default(1000);
            $table->integer('correction')->default(0);
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('expired_notified_at')->nullable();
            $table->unique('company_id');
        });
    }

    public function down(): void
    {
        Schema::table('rates', function (Blueprint $table) {
            // MySQL needs an index for the foreign key before the unique one can go.
            $table->index('company_id');
        });
        Schema::table('rates', function (Blueprint $table) {
            $table->dropUnique(['company_id']);
            $table->dropIndex(['expires_at']);
            $table->dropColumn(['round_to', 'correction', 'expires_at', 'expired_notified_at']);
        });
    }
};
