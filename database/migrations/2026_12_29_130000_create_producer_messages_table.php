<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // From the manufacturer's representative to the super admin, with one answer.
        Schema::create('producer_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 20);
            $table->string('subject');
            $table->text('body');
            $table->string('file')->nullable();
            $table->string('file_name')->nullable();
            $table->timestamp('read_at')->nullable()->index();
            $table->text('reply')->nullable();
            $table->timestamp('replied_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('producer_messages');
    }
};
