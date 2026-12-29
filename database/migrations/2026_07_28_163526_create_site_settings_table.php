<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('phone')->nullable();
            $table->string('telegram')->nullable();
            $table->string('whatsapp')->nullable();
            $table->string('email')->nullable();
            $table->string('address')->nullable();
            $table->json('work_days')->nullable();
            $table->string('work_time_from')->nullable();
            $table->string('work_time_to')->nullable();
            $table->unsignedInteger('usd_rate')->nullable();             // platform USD → UZS rate
            $table->timestamp('usd_rate_checked_at')->nullable();
            $table->unsignedInteger('subscription_price')->nullable();   // null = config/subscription.php
            $table->text('payment_details')->nullable();                 // bank details printed on invoices
            // Off until the super admin switches them on (/admin/settings).
            $table->boolean('notify_telegram')->default(false);
            $table->boolean('notify_mail')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
