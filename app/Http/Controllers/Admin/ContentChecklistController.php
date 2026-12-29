<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\ContentChecklist;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class ContentChecklistController extends Controller
{
    private const PER_PAGE = 25;

    public function __invoke(Request $request): View
    {
        $check = in_array($request->query('check'), array_keys(ContentChecklist::CHECKS), true) ? $request->query('check') : null;
        $status = in_array($request->query('status'), ['published', 'draft', 'done'], true) ? $request->query('status') : null;
        $categories = Category::roots()->with('translations', 'children')->whereNotIn('id', Category::partIds())->get();
        $category = is_scalar($request->query('category_id')) ? $categories->firstWhere('id', (int) $request->query('category_id')) : null;

        $rows = ContentChecklist::rows()
            ->when($category, fn ($all) => $all->whereIn('product.category_id', $category->selfAndChildIds()))
            ->when(in_array($status, ['published', 'draft'], true), fn ($all) => $all->where('product.is_published', $status === 'published'));

        $total = $rows->count();
        $done = $rows->filter(fn ($r) => ! $r['missing'])->count();
        $counts = collect(ContentChecklist::CHECKS)->map(fn ($_, $key) => $rows->filter(fn ($r) => isset($r['missing'][$key]))->count());

        $shown = $rows->filter(fn ($r) => $status === 'done' ? ! $r['missing'] : ($check ? isset($r['missing'][$check]) : (bool) $r['missing']));
        $page = LengthAwarePaginator::resolveCurrentPage();
        $models = (new LengthAwarePaginator($shown->forPage($page, self::PER_PAGE), $shown->count(), self::PER_PAGE, $page, ['path' => $request->url()]))->withQueryString();

        return view('admin.products.checklist', compact('models', 'categories', 'category', 'check', 'status', 'total', 'done', 'counts'));
    }
}
