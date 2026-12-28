<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** What the buyer needs: repair, setup or maintenance (ServiceRequest::KINDS). Older requests are repairs. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('service_requests', 'kind')) {
            Schema::table('service_requests', function (Blueprint $table) {
                $table->string('kind', 20)->default('repair')->after('code')->index();
            });
        }
    }

    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropIndex(['kind']);
            $table->dropColumn('kind');
        });
    }
};
