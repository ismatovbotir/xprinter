<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\PartRequest;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Spare parts and optional devices in one place. They are ordinary products; add and edit use the product form. */
class PartController extends Controller
{
    public function index(): View
    {
        $roots = Category::whereIn('slug', Category::PART_ROOTS)->with(['translations', 'children.translations'])->orderBy('sort_order')->orderBy('id')->get();

        $parts = Product::whereIn('category_id', Category::partIds())
            ->with(['translations', 'category.translations', 'fits'])
            ->withCount(['companyProducts as dealers_count' => fn ($q) => $q->select(\Illuminate\Support\Facades\DB::raw('count(distinct company_id)'))->where('is_available', true)->whereHas('company', fn ($c) => $c->listed())])
            ->orderBy('model_number')->get();

        $requests = PartRequest::where('status', 'pending')->with(['company', 'category.translations'])->oldest('id')->get();

        return view('admin.parts.index', compact('roots', 'parts', 'requests'));
    }

    /** The product form filled from a suggestion; saving it publishes the part. */
    public function review(PartRequest $partRequest): View|RedirectResponse
    {
        return $partRequest->isPending()
            ? view('admin.products.form', ['partRequest' => $partRequest])
            : redirect()->route('admin.parts.index');
    }

    public function reject(Request $request, PartRequest $partRequest): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']], ['reason.*' => 'Rad etish sababini yozing.']);
        $partRequest->reject($data['reason']);

        return redirect()->route('admin.parts.index')->with('success', "«{$partRequest->name}» rad etildi");
    }
}
