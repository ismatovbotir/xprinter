<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parameters', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['string', 'integer', 'boolean'])->default('string');
            $table->boolean('is_tag')->default(false);   // a tag on the listing (color), not a separate product
            $table->boolean('is_filter')->default(false);   // each value is a checkbox in the catalog; yes/no parameters always are
            $table->string('filter_split')->nullable();   // how the filter lists values: null each, 'parts' by "+", '101,200' ranges from these numbers
            $table->string('icon', 40)->nullable();   // key of App\Support\Icons
            $table->string('image')->nullable();      // own picture, public disk
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parameters');
    }
};
