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
 * "Linerless printing": a yes/no parameter of label printers, set per model by the admin.
 * Safe to run again: links and values that already exist are kept. Run it after the catalog seeders.
 */
class LinerlessSeeder extends Seeder
{
    private const NAME = ['uz' => 'Tagliksiz etiketka (linerless)', 'ru' => 'Печать без подложки (linerless)', 'en' => 'Linerless printing'];

    private const VALUES = [
        ['uz' => 'Ha', 'ru' => 'Да', 'en' => 'Yes'],
        ['uz' => "Yo'q", 'ru' => 'Нет', 'en' => 'No'],
    ];

    /** The other label sections get it from "label-printers" below. */
    private const CATEGORIES = ['label-printers', 'linerless-printers', 'mobile-label'];

    private const NOT_FOR = ['wristband-printers', 'label-rfid'];

    /** Only what the factory says: other models stay empty, not "No". */
    private const MODELS = ['xp-q302f', 'xp-q303f'];

    public function run(): void
    {
        $parameter = Parameter::where('type', 'boolean')
            ->whereHas('translations', fn ($q) => $q->where('lang', 'en')->where('name', self::NAME['en']))->first()
            ?? $this->translate(Parameter::create(['type' => 'boolean']), self::NAME);

        foreach (self::VALUES as $names) {
            if (! $parameter->values()->whereHas('translations', fn ($q) => $q->where('lang', 'en')->where('name', $names['en']))->exists()) {
                $this->translate($parameter->values()->create(), $names);
            }
        }

        // Only the first time: later the admin decides in Kategoriyalar.
        if (! CategoryParameter::where('parameter_id', $parameter->id)->exists()) {
            $ids = Category::whereIn('slug', self::CATEGORIES)
                ->orWhereHas('parent', fn ($q) => $q->where('slug', 'label-printers'))
                ->get()->reject(fn (Category $c) => in_array($c->slug, self::NOT_FOR, true))->pluck('id');
            foreach ($ids as $id) {
                CategoryParameter::create(['category_id' => $id, 'parameter_id' => $parameter->id, 'sort_order' => 10, 'is_variant' => false]);
            }
        }

        $yes = $parameter->yesValueId();
        $threeInch = Category::where('slug', 'label-3inch')->value('id');
        foreach (Product::whereIn('slug', self::MODELS)->get() as $product) {
            if (! $product->parameterValues()->where('parameter_id', $parameter->id)->exists()) {
                $product->parameterValues()->attach($yes);
                // Both are 3 inch label printers, so buyers look for them there too.
                if ($threeInch) {
                    $product->categories()->syncWithoutDetaching([$threeInch]);
                }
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
