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
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('company_id')->nullable()->constrained();
            $table->foreignUuid('user_id')->nullable()->constrained();
            $table->foreignId('city_id')->constrained();
            $table->string('name');
            $table->string('postal_code')->nullable();
            $table->text('description')->nullable();
            $table->string('location')->nullable();   // what the owner entered: "41.311158, 69.279737"
            // The same point as numbers, filled by the model.
            $table->decimal('latitude', 9, 6)->nullable();
            $table->decimal('longitude', 9, 6)->nullable();
            $table->index(['latitude', 'longitude']);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};
