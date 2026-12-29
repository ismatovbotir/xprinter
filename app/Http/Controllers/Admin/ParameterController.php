<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Parameter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ParameterController extends Controller
{
    private const FILTER_RULES = [
        'filter_mode' => 'nullable|in:parts,ranges',
        'filter_bounds' => ['nullable', 'required_if:filter_mode,ranges', 'string', 'max:100', 'regex:/^\s*[1-9]\d{0,6}(\s*,\s*[1-9]\d{0,6})*\s*$/'],
    ];

    public function index(Request $request): View
    {
        $parameters = Parameter::with('translations', 'values.translations')
            ->when($request->search, fn($q) =>
                $q->whereHas('translations', fn($t) =>
                    $t->where('name', 'like', "%{$request->search}%")
                )
            )
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.parameters.index', compact('parameters'));
    }

    public function create(): View
    {
        return view('admin.parameters.form');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name_uz'       => 'required|string|max:255',
            'name_ru'       => 'required|string|max:255',
            'name_en'       => 'required|string|max:255',
            'type'          => 'nullable|in:' . implode(',', Parameter::TYPES),
            'category_ids'  => 'nullable|array',
            'category_ids.*'=> 'exists:categories,id',
        ] + self::FILTER_RULES + Parameter::pictureRules());

        $parameter = Parameter::create(['type' => $request->input('type', 'string'), 'is_tag' => $request->boolean('is_tag'), 'is_filter' => $request->boolean('is_filter'), 'filter_split' => $this->filterSplit($request)]);
        $parameter->savePicture($request);

        foreach (['uz', 'ru', 'en'] as $lang) {
            $parameter->translations()->create([
                'lang' => $lang,
                'name' => $request->{"name_{$lang}"},
            ]);
        }

        if ($parameter->type === 'boolean') {
            $this->seedBooleanValues($parameter);
        }

        if ($request->filled('category_ids')) {
            $sync = [];
            foreach ($request->category_ids as $i => $catId) {
                $sync[$catId] = ['sort_order' => $i];
            }
            $parameter->categories()->sync($sync);
        }

        if ($request->filled('category_id')) {
            return redirect()->route('admin.categories.edit', $request->category_id)
                ->with('success', "«{$request->name_uz}» parametri qo'shildi");
        }

        // Straight to the edit page: its values are added there.
        return redirect()->route('admin.parameters.edit', $parameter)
            ->with('success', "«{$request->name_uz}» parametri qo'shildi. Endi qiymatlarini kiriting");
    }

    public function edit(Parameter $parameter): View
    {
        $parameter->load('translations', 'values.translations');
        return view('admin.parameters.form', compact('parameter'));
    }

    public function update(Request $request, Parameter $parameter): RedirectResponse
    {
        $request->validate([
            'name_uz'       => 'required|string|max:255',
            'name_ru'       => 'required|string|max:255',
            'name_en'       => 'required|string|max:255',
            'type'          => 'nullable|in:' . implode(',', Parameter::TYPES),
        ] + self::FILTER_RULES + Parameter::pictureRules());

        foreach (['uz', 'ru', 'en'] as $lang) {
            $parameter->translations()->updateOrCreate(
                ['lang' => $lang],
                ['name' => $request->{"name_{$lang}"}]
            );
        }

        // The quick edit on the category page has neither these flags nor the picture: they stay as they are.
        foreach (['is_tag', 'is_filter'] as $flag) {
            if ($request->has($flag)) {
                $parameter->update([$flag => $request->boolean($flag)]);
            }
        }
        if ($request->has('filter_mode')) {
            $parameter->update(['filter_split' => $this->filterSplit($request)]);
        }
        $parameter->savePicture($request);

        if ($request->filled('type')) {
            $parameter->update(['type' => $request->type]);

            if ($parameter->type === 'boolean' && $parameter->values()->count() === 0) {
                $this->seedBooleanValues($parameter);
            }
        }

        if ($request->filled('category_id')) {
            return redirect()->route('admin.categories.edit', $request->category_id)
                ->with('success', "«{$request->name_uz}» yangilandi");
        }

        return redirect()->route('admin.parameters.index')
            ->with('success', "«{$request->name_uz}» yangilandi");
    }

    public function destroy(Request $request, Parameter $parameter): RedirectResponse
    {
        $name = $parameter->translations->firstWhere('lang', 'uz')?->name ?? "#{$parameter->id}";
        $categoryId = $request->input('category_id');

        if ($parameter->values()->whereHas('products')->exists() || $parameter->values()->whereHas('companyProductSelections')->exists()) {
            $message = "«{$name}» parametrini o'chirib bo'lmaydi — u mahsulotlarda yoki dilerlar assortimentida ishlatilmoqda";

            return $categoryId
                ? redirect()->route('admin.categories.edit', $categoryId)->with('error', $message)
                : redirect()->route('admin.parameters.index')->with('error', $message);
        }

        $parameter->categories()->detach();
        $parameter->values()->delete();
        $parameter->delete();

        if ($categoryId) {
            return redirect()->route('admin.categories.edit', $categoryId)
                ->with('success', "«{$name}» o'chirildi");
        }

        return redirect()->route('admin.parameters.index')
            ->with('success', "«{$name}» o'chirildi");
    }

    /** Value of parameters.filter_split: null, "parts" or the sorted range starts. */
    private function filterSplit(Request $request): ?string
    {
        return match ($request->input('filter_mode')) {
            'parts' => 'parts',
            'ranges' => collect(explode(',', $request->input('filter_bounds')))->map(fn ($n) => (int) trim($n))->unique()->sort()->implode(','),
            default => null,
        };
    }

    private function seedBooleanValues(Parameter $parameter): void
    {
        foreach ([
            ['uz' => 'Ha',  'ru' => 'Да',  'en' => 'Yes'],
            ['uz' => "Yo'q", 'ru' => 'Нет', 'en' => 'No'],
        ] as $names) {
            $value = $parameter->values()->create([]);

            foreach ($names as $lang => $name) {
                $value->translations()->create(['lang' => $lang, 'name' => $name]);
            }
        }
    }
}
