<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A buyer's printer needs repair or a warranty check. Goes to every service
        // center in the buyer's region; the first one to accept takes it.
        // The serial is optional for now: we collect it to build the dataset.
        Schema::create('service_requests', function (Blueprint $table) {
            $table->id();
            $table->string('code', 12)->unique();                 // shown to the buyer, e.g. S-7K4P2Q
            $table->string('kind', 20)->default('repair')->index();
            $table->foreignUuid('company_id')->nullable()->constrained()->nullOnDelete();   // service center
            $table->foreignUuid('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('address_id')->nullable()->constrained()->nullOnDelete();   // the location that took it
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('model_text', 100)->nullable();        // when the model is not in the catalog
            $table->string('serial', 64)->nullable()->index();
            $table->boolean('serial_known')->default(false);      // found in the producer's serial import
            $table->foreignId('region_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 120);
            $table->string('phone', 20);
            $table->text('problem');
            $table->date('purchase_date')->nullable();
            $table->foreignUuid('bought_from_company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->string('bought_from_text', 150)->nullable();
            $table->string('receipt_path')->nullable();           // private disk
            $table->enum('status', ['new', 'received', 'diagnosing', 'waiting_parts', 'repaired', 'returned', 'rejected'])->default('new')->index();
            $table->enum('warranty', ['unknown', 'yes', 'no'])->default('unknown');
            $table->text('center_note')->nullable();               // internal note of the service center
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('closed_at')->nullable();

            // The buyer follows the request on /requests/{token}, without an account.
            $table->string('token', 40)->nullable()->unique();
            $table->string('lang', 2)->default('uz');
            $table->string('telegram_chat_id', 32)->nullable();
            $table->text('reply')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_requests');
    }
};
