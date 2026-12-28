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
        Schema::create('rates', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('company_id')->unique()->constrained();
            $table->foreignUuid('user_id')->constrained();
            $table->integer('rate');
            $table->enum('type',['global','local'])->default('local');
            $table->unsignedInteger('round_to')->default(1000);
            $table->integer('correction')->default(0);
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('expired_notified_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('rates');
    }
};
