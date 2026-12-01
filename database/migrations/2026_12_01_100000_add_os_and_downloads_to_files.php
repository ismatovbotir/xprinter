<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Drivers & Tools (/support/drivers): each file lists the operating systems it runs on and counts downloads;
     * the product link type becomes a plain string so new groups (sdk) need no enum migration.
     */
    public function up(): void
    {
        Schema::table('files', function (Blueprint $table) {
            $table->json('os')->nullable()->after('version');
            $table->unsignedInteger('download_count')->default(0)->after('os');
        });

        Schema::table('product_file', function (Blueprint $table) {
            $table->string('type', 20)->default('driver')->change();
        });
    }

    public function down(): void
    {
        Schema::table('product_file', function (Blueprint $table) {
            $table->enum('type', ['driver', 'manual', 'spec', 'firmware', 'utility', 'other'])->default('driver')->change();
        });

        Schema::table('files', function (Blueprint $table) {
            $table->dropColumn(['os', 'download_count']);
        });
    }
};
