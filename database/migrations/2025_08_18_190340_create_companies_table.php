<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('brand')->nullable();
            $table->string('inn')->nullable();
            $table->string('phone')->nullable();
            $table->string('legal_form')->nullable();
            $table->string('logo')->nullable();
            $table->string('slug')->unique();
            $table->json('types')->nullable();
            $table->timestamp('service_requested_at')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'blocked'])->default('pending');
            $table->enum('vat_status', ['non_payer', 'payer'])->default('non_payer');
            // What the owner declared; the effective vat_status is set only by an admin.
            $table->string('vat_claimed', 10)->nullable();
            // Set while the owner waits for an admin to confirm "VAT payer".
            $table->timestamp('vat_requested_at')->nullable();
            // Snapshot from hippo.uz at sign-up, for the admin to compare with.
            $table->json('registry_data')->nullable();
            $table->enum('manufacturer_status', ['none', 'authorized_partner', 'authorized_distributor'])->default('none');
            $table->timestamp('trial_started_at')->nullable();
            $table->date('paid_until')->nullable();
            // Last reminder sent, "2027-03-27:7", so each one goes out once.
            $table->string('subscription_notice', 20)->nullable();
            $table->text('admin_note')->nullable();
            $table->string('website')->nullable();
            $table->string('token')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
