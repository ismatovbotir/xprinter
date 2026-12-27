<?php

use App\Models\SiteSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** When an admin last changed the platform USD rate or confirmed that it stays. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_settings', fn (Blueprint $table) => $table->timestamp('usd_rate_checked_at')->nullable());
        SiteSetting::forgetCache();
    }

    public function down(): void
    {
        Schema::table('site_settings', fn (Blueprint $table) => $table->dropColumn('usd_rate_checked_at'));
        SiteSetting::forgetCache();
    }
};
