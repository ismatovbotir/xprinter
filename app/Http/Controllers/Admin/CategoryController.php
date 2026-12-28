<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\GeneratesSlug;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Parameter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class CategoryController extends Controller
{
    use GeneratesSlug;

    public function index(Request $request): View
    {
        // Tree order: each root, then its children.
        $categories = Category::query()
            ->select('categories.*')
            ->leftJoin('categories as parents', 'parents.id', '=', 'categories.parent_id')
            ->with(['translations', 'parent.translations'])
            ->withCount('products')
            ->when($request->search, fn($q) =>
                $q->whereHas('translations', fn($t) =>
                    $t->where('name', 'like', "%{$request->search}%")
                )
            )
            ->orderByRaw('COALESCE(parents.sort_order, categories.sort_order)')
            ->orderByRaw('COALESCE(categories.parent_id, categories.id)')
            ->orderByRaw('categories.parent_id IS NOT NULL')
            ->orderBy('categories.sort_order')
            ->paginate(50)
            ->withQueryString();

        return view('admin.categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('admin.categories.form', ['parents' => $this->parentOptions()]);
    }

    /** Only root categories can be parents: the catalog tree is two levels deep. */
    private function parentOptions(?Category $except = null)
    {
        return Category::roots()->with('translations')
            ->when($except, fn($q) => $q->where('id', '!=', $except->id))
            ->get();
    }

    private function treeRules(?Category $category = null): array
    {
        return [
            'parent_id'  => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('categories', 'id')->whereNull('parent_id'),
                             $category ? \Illuminate\Validation\Rule::notIn([$category->id]) : 'nullable'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:65000'],
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name_uz' => 'required|string|max:255',
            'name_ru' => 'required|string|max:255',
            'name_en' => 'required|string|max:255',
        ] + $this->treeRules() + Category::pictureRules());

        $slug = $this->generateUniqueSlug($request->name_en, 'categories');
        $category = Category::create([
            'slug'       => $slug,
            'parent_id'  => $request->integer('parent_id') ?: null,
            'sort_order' => $request->integer('sort_order'),
        ]);

        $category->savePicture($request);

        // A new subcategory starts with its parent's filter parameters.
        if ($category->parent) {
            $category->parameters()->sync($category->parent->parameters->mapWithKeys(fn($p) => [
                $p->id => ['sort_order' => $p->pivot->sort_order, 'is_variant' => $p->pivot->is_variant],
            ])->all());
        }

        foreach (['uz', 'ru', 'en'] as $lang) {
            $category->translations()->create([
                'lang' => $lang,
                'name' => $request->{"name_{$lang}"},
            ]);
        }

        Cache::forget('catalog.categories');

        return redirect()->route('admin.categories.index')
            ->with('success', "«{$request->name_uz}» kategoriyasi qo'shildi");
    }

    public function edit(Category $category): View
    {
        $category->load('translations', 'parameters.translations', 'parameters.values.translations');
        $allParameters = Parameter::with('translations')->get();
        $parents = $category->children()->exists() ? collect() : $this->parentOptions($category);
        return view('admin.categories.form', compact('category', 'allParameters', 'parents'));
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $request->validate([
            'name_uz' => 'required|string|max:255',
            'name_ru' => 'required|string|max:255',
            'name_en' => 'required|string|max:255',
        ] + $this->treeRules($category) + Category::pictureRules());

        // A category that has children stays a root.
        $category->update([
            'parent_id'  => $category->children()->exists() ? null : ($request->integer('parent_id') ?: null),
            'sort_order' => $request->integer('sort_order'),
        ]);
        $category->savePicture($request);

        foreach (['uz', 'ru', 'en'] as $lang) {
            $category->translations()->updateOrCreate(
                ['lang' => $lang],
                ['name' => $request->{"name_{$lang}"}]
            );
        }

        Cache::forget('catalog.categories');

        return redirect()->route('admin.categories.index')
            ->with('success', "«{$request->name_uz}» yangilandi");
    }

    public function attachParameter(Request $request, Category $category): RedirectResponse
    {
        $request->validate([
            'parameter_id' => 'required|exists:parameters,id',
            'sort_order'   => 'nullable|integer|min:0',
        ]);

        $category->parameters()->syncWithoutDetaching([
            $request->input('parameter_id') => [
                'sort_order' => $request->input('sort_order', 0),
            ],
        ]);

        return back()->with('success', 'Parametr biriktirildi');
    }

    public function toggleParameterVariant(Category $category, Parameter $parameter): RedirectResponse
    {
        $pivot = $category->parameters()->where('parameter_id', $parameter->id)->first()?->pivot;

        if ($pivot) {
            $category->parameters()->updateExistingPivot($parameter->id, [
                'is_variant' => !$pivot->is_variant,
            ]);
        }

        return back()->with('success', 'Yangilandi');
    }

    public function detachParameter(Category $category, Parameter $parameter): RedirectResponse
    {
        $category->parameters()->detach($parameter->id);

        return back()->with('success', 'Parametr olib tashlandi');
    }

    public function destroy(Category $category): RedirectResponse
    {
        $name = $category->translations->firstWhere('lang', 'uz')?->name ?? $category->slug;
        $category->delete();
        Cache::forget('catalog.categories');

        return redirect()->route('admin.categories.index')
            ->with('success', "«{$name}» o'chirildi");
    }
}
