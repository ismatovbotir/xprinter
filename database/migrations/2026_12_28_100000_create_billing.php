<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_payments', function (Blueprint $table) {
            $table->date('paid_on')->nullable();
            $table->string('method', 10)->default('bank');
            $table->timestamp('cancelled_at')->nullable();
        });
        DB::table('subscription_payments')->update(['paid_on' => DB::raw('date(created_at)')]);

        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('number', 20)->nullable()->unique();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_id')->nullable()->constrained('subscription_payments')->nullOnDelete();
            $table->unsignedSmallInteger('months');
            $table->unsignedBigInteger('amount');
            $table->string('status', 10)->default('open')->index();   // open | paid | cancelled
            $table->date('due_on');
            $table->timestamps();
        });

        Schema::table('site_settings', function (Blueprint $table) {
            $table->unsignedInteger('subscription_price')->nullable();   // null = config/subscription.php
            $table->text('payment_details')->nullable();                 // bank details printed on invoices
        });
    }

    public function down(): void
    {
        Schema::table('site_settings', fn (Blueprint $table) => $table->dropColumn(['subscription_price', 'payment_details']));
        Schema::dropIfExists('invoices');
        Schema::table('subscription_payments', fn (Blueprint $table) => $table->dropColumn(['paid_on', 'method', 'cancelled_at']));
    }
};
