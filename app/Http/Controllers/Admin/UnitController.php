<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Packing units: box, pallet, roll. The piece is built in: every product has it. */
class UnitController extends Controller
{
    public function index(): View
    {
        return view('admin.units.index', ['units' => Unit::withCount('productUnits')->orderBy('id')->get()]);
    }

    public function create(): View
    {
        return view('admin.units.form', ['unit' => new Unit]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new Unit);
    }

    public function edit(Unit $unit): View
    {
        return view('admin.units.form', compact('unit'));
    }

    public function update(Request $request, Unit $unit): RedirectResponse
    {
        return $this->save($request, $unit);
    }

    public function destroy(Unit $unit): RedirectResponse
    {
        if ($count = $unit->productUnits()->count()) {
            return back()->with('error', "«{$unit->name('uz')}» {$count} ta mahsulotda ishlatilgan. Avval uni mahsulotlardan olib tashlang.");
        }
        $unit->delete();

        return back()->with('success', "«{$unit->name('uz')}» o'chirildi");
    }

    private function save(Request $request, Unit $unit): RedirectResponse
    {
        $rules = [];
        foreach (['uz' => 'dona', 'ru' => 'штука', 'en' => 'piece'] as $lang => $piece) {
            $rules["name_{$lang}"] = ['required', 'string', 'max:50',
                Rule::unique('unit_translations', 'name')->where('lang', $lang)->ignore($unit->id, 'unit_id'),
                fn ($field, $value, $fail) => mb_strtolower(trim($value)) !== $piece || $fail('Dona har bir mahsulotda bor, uni yaratish shart emas.')];
        }
        $data = $request->validate($rules, ['required' => 'Nomini kiriting.', 'unique' => 'Bunday birlik bor.']);

        DB::transaction(function () use ($unit, $data) {
            if (! $unit->exists) {
                $unit->fill(['code' => Unit::newCode($data['name_en'])])->save();
            }
            foreach (['uz', 'ru', 'en'] as $lang) {
                $unit->translations()->updateOrCreate(['lang' => $lang], ['name' => $data["name_{$lang}"]]);
            }
        });

        return redirect()->route('admin.units.index')->with('success', "«{$data['name_uz']}» saqlandi");
    }
}
