<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** A tag (color): the dealer may tick several values or none on one listing. Other options stay one of a list. */
return new class extends Migration
{
    public function up(): void
    {
        // MySQL can't undo half a migration, so every step may run again.
        if (! Schema::hasColumn('parameters', 'is_tag')) {
            Schema::table('parameters', fn (Blueprint $table) => $table->boolean('is_tag')->default(false));
        }

        // New index first: MySQL needs one on company_product_id for the foreign key.
        if (! Schema::hasIndex('company_product_parameter_values', 'cppv_listing_parameter_value_unique')) {
            Schema::table('company_product_parameter_values', function (Blueprint $table) {
                $table->unique(['company_product_id', 'parameter_id', 'parameter_value_id'], 'cppv_listing_parameter_value_unique');
            });
        }
        // Found by its columns: older databases have it under another name.
        $old = collect(Schema::getIndexes('company_product_parameter_values'))
            ->first(fn (array $index) => $index['unique'] && $index['columns'] === ['company_product_id', 'parameter_id']);
        if ($old) {
            Schema::table('company_product_parameter_values', fn (Blueprint $table) => $table->dropUnique($old['name']));
        }

        DB::table('parameters')->whereIn('id', DB::table('parameter_translations')->where('lang', 'uz')->where('name', 'Rang')->select('parameter_id'))->update(['is_tag' => true]);
    }

    public function down(): void
    {
        // The old index allows one value per parameter: keep the first.
        $keep = DB::table('company_product_parameter_values')->selectRaw('MIN(id) as id')->groupBy('company_product_id', 'parameter_id')->pluck('id');
        DB::table('company_product_parameter_values')->whereNotIn('id', $keep)->delete();
        Schema::table('company_product_parameter_values', fn (Blueprint $table) => $table->unique(['company_product_id', 'parameter_id'], 'cppv_company_product_parameter_unique'));
        Schema::table('company_product_parameter_values', fn (Blueprint $table) => $table->dropUnique('cppv_listing_parameter_value_unique'));
        Schema::table('parameters', fn (Blueprint $table) => $table->dropColumn('is_tag'));
    }
};
