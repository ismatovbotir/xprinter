<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            // Set while the owner waits for an admin to confirm "VAT payer".
            $table->timestamp('vat_requested_at')->nullable()->after('vat_claimed');
        });

        // Dealers who said "VAT payer" at sign-up and were not confirmed yet are already waiting.
        DB::table('companies')->where('vat_claimed', 'payer')->where('vat_status', 'non_payer')
            ->update(['vat_requested_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('companies', fn (Blueprint $table) => $table->dropColumn('vat_requested_at'));
    }
};
