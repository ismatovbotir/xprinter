<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('company_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedTinyInteger('months');
            $table->unsignedBigInteger('amount');            // UZS
            $table->date('period_from');
            $table->date('period_to');
            $table->date('paid_on')->nullable();
            $table->string('method', 10)->default('bank');
            $table->timestamp('cancelled_at')->nullable();
            $table->string('note')->nullable();
            $table->timestamps();
        });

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
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
        Schema::dropIfExists('subscription_payments');
    }
};
