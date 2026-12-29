<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parameter_values', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parameter_id')->constrained();
            $table->string('solution', 20)->nullable()->unique();   // "Industry" values: key of App\Support\Solutions, whose page shows these models
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parameter_values');
    }
};
