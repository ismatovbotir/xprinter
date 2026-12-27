<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Spare parts and optional accessories (linked to the printers they fit), and packing units of every product. */
return new class extends Migration
{
    /** slug => [parent slug, uz, ru, en] */
    private const CATEGORIES = [
        'accessories' => [null, "Qo'shimcha qurilmalar", 'Дополнительные устройства', 'Optional accessories'],
        'addon-cutter' => ['accessories', 'Kesgich (cutter)', 'Отрезчик (cutter)', 'Cutter'],
        'addon-peeler' => ['accessories', 'Etiketka ajratgich (peeler)', 'Отделитель этикеток (peeler)', 'Peeler'],
        'addon-label-holder' => ['accessories', 'Etiketka rulon ushlagichi', 'Держатель рулона этикеток', 'Label roll holder'],
        'spare-parts' => [null, 'Ehtiyot qismlar', 'Запчасти', 'Spare parts'],
        'spare-print-heads' => ['spare-parts', 'Termogolovkalar', 'Термоголовки', 'Print heads'],
        'spare-rollers' => ['spare-parts', 'Rezina vallar', 'Прижимные валы', 'Platen rollers'],
        'spare-boards' => ['spare-parts', 'Platalar', 'Платы', 'Boards'],
        'spare-power' => ['spare-parts', 'Quvvat bloklari', 'Блоки питания', 'Power supplies'],
    ];

    public function up(): void
    {
        Schema::create('product_fits', function (Blueprint $table) {
            $table->foreignId('part_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('printer_id')->constrained('products')->cascadeOnDelete();
            $table->primary(['part_id', 'printer_id']);
        });

        // The main unit is always the piece; a row says how many pieces one box or pallet holds.
        Schema::create('product_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('unit', 10);
            $table->unsignedInteger('quantity');
            $table->timestamps();
            $table->unique(['product_id', 'unit']);
        });

        $order = (int) DB::table('categories')->max('sort_order');
        $ids = [];
        foreach (self::CATEGORIES as $slug => [$parent, $uz, $ru, $en]) {
            $id = DB::table('categories')->where('slug', $slug)->value('id')
                ?? DB::table('categories')->insertGetId([
                    'slug' => $slug, 'parent_id' => $parent ? $ids[$parent] : null, 'sort_order' => ++$order,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            $ids[$slug] = $id;
            foreach (['uz' => $uz, 'ru' => $ru, 'en' => $en] as $lang => $name) {
                DB::table('category_translations')->updateOrInsert(['category_id' => $id, 'lang' => $lang], ['name' => $name, 'updated_at' => now()]);
            }
        }

        // Factory data: "Packing": "24 units/carton".
        foreach (DB::table('products')->where('specs', 'like', '%carton%')->get(['id', 'specs']) as $product) {
            if (preg_match('/^(\d+)\s*units\/carton$/i', trim((string) (json_decode($product->specs, true)['Packing'] ?? '')), $m) && $m[1] > 1) {
                DB::table('product_units')->insert(['product_id' => $product->id, 'unit' => 'box', 'quantity' => (int) $m[1], 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        Cache::forget('catalog.categories');
    }

    /** The categories stay: products may already be in them. */
    public function down(): void
    {
        Schema::dropIfExists('product_units');
        Schema::dropIfExists('product_fits');
    }
};
