<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** "platform": a request for a model nobody sells; the super admin answers it. */
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->enum('type', ['dealer', 'region', 'platform'])->default('dealer')->change();
        });
    }

    public function down(): void
    {
        DB::table('leads')->where('type', 'platform')->update(['type' => 'region']);
        Schema::table('leads', function (Blueprint $table) {
            $table->enum('type', ['dealer', 'region'])->default('dealer')->change();
        });
    }
};
