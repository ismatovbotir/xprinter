<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        // Tree order for the filter: each root followed by its children.
        $categories = Category::roots()->with(['translations', 'children.translations'])->get()
            ->flatMap(fn($root) => collect([$root])->merge($root->children->each(fn($c) => $c->setRelation('parent', $root))));
        $search     = $request->input('search');
        $categoryId = $request->input('category_id');

        $products = Product::with(['translations', 'category.translations'])->withCount('leaflets')
            // Grouped so the OR doesn't escape the category filter.
            ->when($search, fn($q) => $q->where(fn($w) =>
                $w->where('model_number', 'like', "%{$search}%")
                  ->orWhereHas('translations', fn($t) =>
                      $t->where('name', 'like', "%{$search}%")
                  )
            ))
            // A parent category also shows its subcategories' products.
            ->when($categoryId && ($category = Category::find($categoryId)), fn($q) =>
                $q->inCategories($category->selfAndChildIds())
            )
            ->when(in_array($request->input('status'), ['published', 'draft'], true), fn ($q) =>
                $q->where('is_published', $request->input('status') === 'published')
            )
            ->when($request->input('status') === 'missing', fn ($q) =>
                $q->missingSpecs()->with(['category.parameters.translations', 'parameterValues'])
            )
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $draftCount = Product::where('is_published', false)->count();

        return view('admin.products.index', compact('products', 'categories', 'draftCount'));
    }

    /** Show on the site or hide. The wanted state is sent, so a double click changes nothing. */
    public function publish(Request $request, Product $product): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['published' => ['required', 'boolean']]);
        $product->update(['is_published' => (bool) $data['published']]);

        if ($request->expectsJson()) {   // the switch in the list
            return response()->json(['published' => $product->is_published, 'drafts' => Product::where('is_published', false)->count()]);
        }

        return back()->with('success', "«{$product->model_number}» " . ($product->is_published ? 'saytda chop etildi' : 'saytdan yashirildi'));
    }

    public function create(): View
    {
        return view('admin.products.form');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'category_id'    => 'required|exists:categories,id',
            'model_number'   => 'required|string|max:100',
            'slug'           => 'required|string|max:150|unique:products,slug|regex:/^[a-z0-9-]+$/',
            'name_uz'        => 'required|string|max:255',
            'name_ru'        => 'required|string|max:255',
            'name_en'        => 'required|string|max:255',
            'description_uz' => 'nullable|string',
            'description_ru' => 'nullable|string',
            'description_en' => 'nullable|string',
        ]);

        $product = Product::create([
            'category_id'  => $request->category_id,
            'slug'         => $request->slug,
            'model_number' => $request->model_number,
        ]);

        foreach (['uz', 'ru', 'en'] as $lang) {
            $product->translations()->create([
                'lang'        => $lang,
                'name'        => $request->{"name_{$lang}"},
                'description' => $request->{"description_{$lang}"},
            ]);
        }

        Cache::forget('catalog.categories');
        Cache::forget('home.featured');
        \App\Http\Controllers\HomeController::forgetShowcase();

        return redirect()->route('admin.products.index')
            ->with('success', "«{$request->model_number}» mahsuloti qo'shildi");
    }

    public function edit(Product $product): View
    {
        $product->load('translations', 'parameterValues');
        return view('admin.products.form', compact('product'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $request->validate([
            'category_id'    => 'required|exists:categories,id',
            'model_number'   => 'required|string|max:100',
            'slug'           => "required|string|max:150|unique:products,slug,{$product->id}|regex:/^[a-z0-9-]+$/",
            'name_uz'        => 'required|string|max:255',
            'name_ru'        => 'required|string|max:255',
            'name_en'        => 'required|string|max:255',
            'description_uz' => 'nullable|string',
            'description_ru' => 'nullable|string',
            'description_en' => 'nullable|string',
        ]);

        $product->update([
            'category_id'  => $request->category_id,
            'slug'         => $request->slug,
            'model_number' => $request->model_number,
        ]);

        foreach (['uz', 'ru', 'en'] as $lang) {
            $product->translations()->updateOrCreate(
                ['lang' => $lang],
                [
                    'name'        => $request->{"name_{$lang}"},
                    'description' => $request->{"description_{$lang}"},
                ]
            );
        }

        Cache::forget('catalog.categories');
        Cache::forget('home.featured');
        \App\Http\Controllers\HomeController::forgetShowcase();

        return redirect()->route('admin.products.index')
            ->with('success', "«{$request->model_number}» yangilandi");
    }

    public function destroy(Product $product): RedirectResponse
    {
        $name = $product->model_number;
        $product->delete();
        Cache::forget('catalog.categories');
        Cache::forget('home.featured');
        \App\Http\Controllers\HomeController::forgetShowcase();

        return redirect()->route('admin.products.index')
            ->with('success', "«{$name}» o'chirildi");
    }
}
