<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductLeaflet;
use App\Services\ProductDatasheet;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Texts of a product's PDF leaflet in uz / ru / en. The PDF itself is built in the browser. */
class LeafletController extends Controller
{
    public const MAX = ['description' => 900, 'features' => 1000, 'specs' => 8000];

    public function edit(Product $product): View
    {
        $texts = [];
        foreach (ProductDatasheet::LANGS as $lang) {
            $texts[$lang] = ProductDatasheet::texts($product, $lang);
        }

        return view('admin.products.leaflet', ['product' => $product, 'texts' => $texts, 'prepared' => $product->leaflets->pluck('lang')->all()]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $rules = [];
        foreach (ProductDatasheet::LANGS as $lang) {
            foreach (self::MAX as $field => $max) {
                $rules["{$field}_{$lang}"] = ['nullable', 'string', "max:{$max}"];
            }
        }
        $data = $request->validate($rules, ['max' => 'Matn juda uzun: ko\'pi bilan :max belgi.']);

        foreach (ProductDatasheet::LANGS as $lang) {
            // A field left as the product card gives it is not stored, so it keeps following the card.
            $auto = ProductDatasheet::texts($product, $lang, auto: true);
            $own = [];
            foreach (ProductLeaflet::FIELDS as $field) {
                $text = trim(str_replace("\r\n", "\n", (string) ($data["{$field}_{$lang}"] ?? '')));
                $own[$field] = $text === '' || $text === $auto[$field] ? null : $text;
            }
            array_filter($own)
                ? $product->leaflets()->updateOrCreate(['lang' => $lang], $own)
                : $product->leaflets()->where('lang', $lang)->delete();
        }

        return redirect()->route('admin.products.leaflet.edit', $product)->with('success', "{$product->model_number}: PDF ma'lumotlari saqlandi");
    }
}
