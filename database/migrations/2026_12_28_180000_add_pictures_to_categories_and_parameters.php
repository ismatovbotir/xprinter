<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['categories', 'parameters'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->string('icon', 40)->nullable();   // key of App\Support\Icons
                $table->string('image')->nullable();      // own picture, public disk
            });
        }
    }

    public function down(): void
    {
        foreach (['categories', 'parameters'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn(['icon', 'image']));
        }
    }
};
