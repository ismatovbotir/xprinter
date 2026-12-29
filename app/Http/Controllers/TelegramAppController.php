<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TelegramAppController extends Controller
{
    public function index(Request $request): View
    {
        // The bot opens the page in the person's language; the session keeps it for the next pages.
        $lang = $request->query('lang');
        if (in_array($lang, ['uz', 'ru', 'en'], true)) {
            $request->session()->put('lang', $lang);
            app()->setLocale($lang);
        }

        $categories = Category::tree()->where('products_count', '>', 0)->values();

        $activeCategory = null;
        $products = collect();

        if ($slug = $request->query('category')) {
            $activeCategory = Category::where('slug', $slug)->first();

            if ($activeCategory) {
                $products = Product::published()->with(['translations', 'photos'])
                    ->inCategories($activeCategory->selfAndChildIds())
                    ->get();
            }
        }

        return view('telegram.app', compact('categories', 'activeCategory', 'products'));
    }
}
