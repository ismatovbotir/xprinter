<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\View\View;

/** Spare parts and optional devices in one place. They are ordinary products; add and edit use the product form. */
class PartController extends Controller
{
    public function index(): View
    {
        $roots = Category::whereIn('slug', Category::PART_ROOTS)->with(['translations', 'children.translations'])->orderBy('sort_order')->orderBy('id')->get();

        $parts = Product::whereIn('category_id', Category::partIds())
            ->with(['translations', 'category.translations', 'fits'])
            ->withCount(['companyProducts as dealers_count' => fn ($q) => $q->where('is_available', true)->whereHas('company', fn ($c) => $c->listed())])
            ->orderBy('model_number')->get();

        return view('admin.parts.index', compact('roots', 'parts'));
    }
}
