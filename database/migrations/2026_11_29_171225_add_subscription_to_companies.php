<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reseller subscription: the free trial starts when the company adds its first product
 * (trial_started_at); after it, offers stay public while paid_until is in the future.
 * Payments are offline — admin records them in subscription_payments.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->timestamp('trial_started_at')->nullable()->after('manufacturer_status');
            $table->date('paid_until')->nullable()->after('trial_started_at');
        });

        Schema::create('subscription_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('months');
            $table->unsignedBigInteger('amount');            // UZS
            $table->date('period_from');
            $table->date('period_to');
            $table->string('note')->nullable();
            $table->timestamps();
        });

        // Dealers already selling get a fresh free month from today instead of being cut off.
        DB::table('companies')
            ->whereNull('trial_started_at')
            ->whereIn('id', DB::table('company_products')->select('company_id'))
            ->update(['trial_started_at' => now()]);
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_payments');
        Schema::table('companies', fn (Blueprint $table) => $table->dropColumn(['trial_started_at', 'paid_until']));
    }
};
