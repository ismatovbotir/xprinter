<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * XprinterCatalogSeeder created a new parameter value on every run for rewritten names
     * (19 × "Wireless (Wi-Fi)"). Merge values with the same parameter and en name into the
     * oldest one, repoint products and dealer listings, then delete the copies.
     */
    public function up(): void
    {
        $groups = DB::table('parameter_values as v')
            ->join('parameter_value_translations as t', fn ($j) => $j->on('t.parameter_value_id', '=', 'v.id')->where('t.lang', 'en'))
            ->select('v.parameter_id', 't.name', 'v.id')
            ->orderBy('v.id')
            ->get()
            ->groupBy(fn ($r) => $r->parameter_id . "\0" . $r->name)
            ->filter(fn ($rows) => $rows->count() > 1);

        DB::transaction(function () use ($groups) {
            foreach ($groups as $rows) {
                $keep = $rows->first()->id;
                $dupes = $rows->skip(1)->pluck('id')->all();

                // Products: point at the kept value, dropping rows that would now repeat.
                $products = DB::table('product_parameter_values')->whereIn('parameter_value_id', $dupes)->pluck('product_id')->unique();
                foreach ($products as $productId) {
                    $hasKeep = DB::table('product_parameter_values')
                        ->where(['product_id' => $productId, 'parameter_value_id' => $keep])->exists();
                    $q = DB::table('product_parameter_values')->where('product_id', $productId)->whereIn('parameter_value_id', $dupes);
                    if ($hasKeep) {
                        $q->delete();
                    } else {
                        $first = $q->orderBy('id')->value('id');
                        DB::table('product_parameter_values')->where('id', $first)->update(['parameter_value_id' => $keep]);
                        DB::table('product_parameter_values')->where('product_id', $productId)->whereIn('parameter_value_id', $dupes)->delete();
                    }
                }

                // Dealer listings: one value per (listing, parameter), so a plain repoint is safe.
                DB::table('company_product_parameter_values')->whereIn('parameter_value_id', $dupes)->update(['parameter_value_id' => $keep]);

                DB::table('parameter_values')->whereIn('id', $dupes)->delete(); // translations cascade
            }
        });
    }

    public function down(): void
    {
        // Merged duplicates are not restored.
    }
};
