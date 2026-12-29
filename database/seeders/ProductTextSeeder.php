<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Services\ContentChecklist;
use Illuminate\Database\Seeder;

/**
 * Descriptions written for each model, data/product-texts.json: slug => uz, ru, en. Facts only from the model's spec sheet.
 * Replaces the automatic sentence and the factory's bullet list; a text the admin has written or edited stays.
 */
class ProductTextSeeder extends Seeder
{
    public function run(): void
    {
        $texts = json_decode(file_get_contents(database_path('seeders/data/product-texts.json')), true, flags: JSON_THROW_ON_ERROR);

        Product::with('translations')->whereIn('slug', array_keys($texts))->each(function (Product $product) use ($texts) {
            foreach ($texts[$product->slug] as $lang => $text) {
                $translation = $product->translations->firstWhere('lang', $lang);
                if ($translation && ! ContentChecklist::isOwnText($translation)) {
                    $translation->update(['description' => $text]);
                }
            }
        });
    }
}
