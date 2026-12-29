<?php

namespace Database\Seeders;

use App\Http\Controllers\CatalogFeedController;
use App\Models\Category;
use App\Models\CategoryParameter;
use App\Models\Parameter;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

/**
 * "Work environment": printers made for a special place, for now the kitchen. A catalog filter; the admin
 * adds other places as values. Safe to run again: links and values that already exist are kept.
 * Run it after the catalog seeders.
 */
class WorkEnvironmentSeeder extends Seeder
{
    private const NAME = ['uz' => 'Ish sharoiti', 'ru' => 'Условия работы', 'en' => 'Work environment'];

    private const KITCHEN = ['uz' => 'Oshxona uchun', 'ru' => 'Для кухни', 'en' => 'For kitchens'];

    /** Receipt sections; "receipt-printers" also gives it to its subcategories. */
    private const CATEGORIES = ['receipt-printers', 'cloud-printers'];

    /** Models the factory itself calls kitchen printers. The admin ticks others. */
    private const MODELS = ['XP-D300M', 'XP-Q80K', 'XP-T300L'];

    public function run(): void
    {
        $english = fn (string $name) => fn ($q) => $q->where('lang', 'en')->where('name', $name);

        $parameter = Parameter::whereHas('translations', $english(self::NAME['en']))->first();
        if (! $parameter) {
            $parameter = $this->translate(Parameter::create(['type' => 'string', 'is_filter' => true]), self::NAME);

            $ids = Category::whereIn('slug', self::CATEGORIES)
                ->orWhereHas('parent', fn ($q) => $q->where('slug', 'receipt-printers'))->pluck('id');
            foreach ($ids as $id) {
                CategoryParameter::create(['category_id' => $id, 'parameter_id' => $parameter->id, 'sort_order' => 11, 'is_variant' => false]);
            }

            $kitchen = $this->translate($parameter->values()->create(), self::KITCHEN);
            foreach (Product::whereIn('model_number', self::MODELS)->get() as $product) {
                $product->parameterValues()->syncWithoutDetaching([$kitchen->id]);
            }
        }

        Cache::forget('catalog.categories');
        CatalogFeedController::forget();
    }

    private function translate($model, array $names)
    {
        foreach ($names as $lang => $name) {
            $model->translations()->create(['lang' => $lang, 'name' => $name]);
        }

        return $model;
    }
}
