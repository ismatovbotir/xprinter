<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\ContentChecklist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ContentChecklistController extends Controller
{
    private const PER_PAGE = 25;

    public function index(Request $request): View
    {
        [$rows, $shown, $filters] = $this->filtered($request);

        $total = $rows->count();
        $done = $rows->filter(fn ($r) => ! $r['missing'])->count();
        $counts = collect(ContentChecklist::CHECKS)->map(fn ($_, $key) => $rows->filter(fn ($r) => isset($r['missing'][$key]))->count());

        $page = LengthAwarePaginator::resolveCurrentPage();
        $models = (new LengthAwarePaginator($shown->forPage($page, self::PER_PAGE), $shown->count(), self::PER_PAGE, $page, ['path' => $request->url()]))->withQueryString();

        return view('admin.products.checklist', compact('models', 'total', 'done', 'counts') + $filters);
    }

    /** Show on the site or hide: the ticked models, or everything the filters in the address match. */
    public function publish(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'published' => ['required', 'boolean'],
            'all' => ['nullable', 'boolean'],
            'ids' => ['required_without:all', 'array', 'max:'.self::PER_PAGE],
            'ids.*' => ['integer'],
        ], ['ids.required_without' => 'Avval modellarni tanlang.']);
        $published = (bool) $data['published'];

        $products = $request->boolean('all')
            ? $this->filtered($request)[1]->pluck('product')->where('is_published', ! $published)
            : Product::printers()->whereKey($data['ids'] ?? [])->where('is_published', ! $published)->get();

        // One by one: each change is written to the activity log.
        DB::transaction(fn () => $products->each(fn (Product $p) => Product::whereKey($p->id)->first()?->update(['is_published' => $published])));

        // Without the page number: the list may have become shorter.
        return redirect()->route('admin.checklist', $request->only(['check', 'status', 'category_id']))->with('success', $products->isEmpty()
            ? "O'zgarish yo'q: tanlangan modellar allaqachon ".($published ? 'saytda' : 'yashirilgan')
            : "{$products->count()} ta model ".($published ? 'saytda chop etildi' : 'saytdan yashirildi'));
    }

    /** @return array{0: Collection, 1: Collection, 2: array} models of the category and status, those of them in the list, the filters */
    private function filtered(Request $request): array
    {
        $check = in_array($request->query('check'), array_keys(ContentChecklist::CHECKS), true) ? $request->query('check') : null;
        $status = in_array($request->query('status'), ['published', 'draft', 'done'], true) ? $request->query('status') : null;
        $categories = Category::roots()->with('translations', 'children')->whereNotIn('id', Category::partIds())->get();
        $category = is_scalar($request->query('category_id')) ? $categories->firstWhere('id', (int) $request->query('category_id')) : null;

        $rows = ContentChecklist::rows()
            ->when($category, fn ($all) => $all->whereIn('product.category_id', $category->selfAndChildIds()))
            ->when(in_array($status, ['published', 'draft'], true), fn ($all) => $all->where('product.is_published', $status === 'published'));

        $shown = $rows->filter(fn ($r) => match (true) {
            $status === 'done' => ! $r['missing'],
            $check !== null => isset($r['missing'][$check]),
            $status !== null => true,   // all drafts, or all published models, complete ones too
            default => (bool) $r['missing'],
        });

        return [$rows, $shown, compact('categories', 'category', 'check', 'status')];
    }
}
