<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Driver types (/admin/drivers): one entry per kind + printer type + OS. The entry is created first;
     * its file can be uploaded later and replaced, while the entry, its link and its name stay the same.
     * kind is null for ordinary library files that are linked to single products.
     */
    public function up(): void
    {
        Schema::table('files', function (Blueprint $table) {
            $table->string('kind', 20)->nullable()->after('name')->index();
            $table->string('printer_type', 20)->nullable()->after('kind');
            $table->timestamp('file_updated_at')->nullable()->after('download_count');
            $table->string('file_path')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('files', function (Blueprint $table) {
            $table->dropIndex(['kind']);
            $table->dropColumn(['kind', 'printer_type', 'file_updated_at']);
        });
    }
};
