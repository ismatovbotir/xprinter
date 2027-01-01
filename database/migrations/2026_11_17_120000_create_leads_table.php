<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Every buyer contact. A region request starts without a company: all dealers
        // in the region are notified and the first one to accept takes it.
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('company_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('version')->nullable();   // the version the buyer chose: "USB + LAN"
            $table->foreignId('region_id')->nullable()->constrained()->nullOnDelete();
            // The dealer's location the buyer wrote to; a region request gets it when somebody accepts it.
            $table->foreignId('address_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('type', ['dealer', 'region', 'platform'])->default('dealer');
            $table->enum('source', ['product_page', 'partner_page', 'region_form', 'telegram', 'chatbot'])->default('product_page');
            $table->string('name', 120);
            $table->string('phone', 20);
            $table->text('message')->nullable();
            $table->enum('status', ['new', 'in_progress', 'won', 'lost', 'spam'])->default('new')->index();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('unclaimed_notified_at')->nullable();

            // The buyer follows the request on /requests/{token}, without an account.
            $table->string('token', 40)->nullable()->unique();
            $table->string('lang', 2)->default('uz');
            $table->string('telegram_chat_id', 32)->nullable();
            $table->text('reply')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->timestamp('reminded_at')->nullable();    // the dealer was reminded
            $table->timestamp('nudged_at')->nullable();      // the buyer was told that nobody answered
            $table->timestamp('passed_on_at')->nullable();   // the buyer sent the request to other dealers
            $table->timestamps();

            $table->index(['company_id', 'status']);
            $table->index(['type', 'company_id', 'region_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
