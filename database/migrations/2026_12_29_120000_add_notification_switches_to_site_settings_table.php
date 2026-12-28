<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Off until the super admin switches them on (/admin/settings).
        Schema::table('site_settings', function (Blueprint $table) {
            $table->boolean('notify_telegram')->default(false);
            $table->boolean('notify_mail')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', function (Blueprint $table) {
            $table->dropColumn(['notify_telegram', 'notify_mail']);
        });
    }
};
