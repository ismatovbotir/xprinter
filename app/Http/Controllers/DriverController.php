<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\File;
use App\Models\KbArticle;
use App\Models\Product;
use App\Services\DailyStats;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Public Drivers & Tools: /support/drivers — find a model, download its drivers, utilities, SDK, firmware and manuals.
 * Driver types (files.kind) serve every receipt or label printer; older files may still be linked to
 * single models through product_file. Product documents are the browser-built PDF (ProductDatasheet).
 */
class DriverController extends Controller
{
    public function index(Request $request): View
    {
        $q = $this->searchTerm($request);

        // Driver types: filtered by printer type and OS, or by name when searching.
        $type = in_array($t = $this->searchTerm($request, 'type'), ['receipt', 'label'], true) ? $t : null;
        $os = array_key_exists($o = $this->searchTerm($request, 'os'), File::OS) ? $o : null;
        $allDrivers = File::driverTypes()->ready()->orderBy('name')->get();
        $drivers = $allDrivers
            ->filter(fn (File $f) => (! $type || in_array($f->printer_type, [$type, 'all'], true))
                && (! $os || in_array($os, $f->os ?? [], true))
                && ($q === '' || mb_stripos($f->name, $q) !== false))
            ->groupBy('kind')->sortKeys();
        $driverOs = $allDrivers->flatMap(fn (File $f) => $f->os ?? [])->unique()->values();

        // Top-level category tabs, only those with at least one model that has files.
        $tabs = Category::tree()
            ->filter(fn (Category $root) => Product::published()->whereHas('files')->inCategories($root->selfAndChildIds())->exists())
            ->values();

        $active = $request->filled('category') ? $tabs->firstWhere('slug', $request->query('category')) : null;

        $products = Product::published()->printers()->with(['translations', 'category.translations'])
            // A search also finds models that have no files of their own but are covered by a driver type.
            ->when($q === '' || $allDrivers->isEmpty(), fn (Builder $b) => $b->whereHas('files'))
            ->withCount('files')
            ->when($active, fn (Builder $b) => $b->inCategories($active->selfAndChildIds()))
            ->when($q !== '', fn (Builder $b) => $b->where(fn (Builder $w) => $w
                ->where('model_number', 'like', "%{$q}%")
                ->orWhereHas('translations', fn (Builder $t) => $t->where('name', 'like', "%{$q}%"))))
            ->orderBy('model_number')
            ->paginate(24)
            ->withQueryString();

        DailyStats::search($request, 'help', $q, $products->total() + $drivers->count());

        $popular = File::whereHas('products', fn ($p) => $p->published())
            ->with(['products' => fn ($p) => $p->published()])
            ->where('download_count', '>', 0)
            ->orderByDesc('download_count')
            ->limit(6)
            ->get();

        return view('support.drivers.index', compact('q', 'tabs', 'active', 'products', 'popular', 'type', 'os', 'drivers', 'driverOs', 'allDrivers'));
    }

    public function show(Request $request, string $slug): View
    {
        $product = Product::published()->with(['translations', 'category.translations', 'category.parent', 'files'])
            ->where('slug', $slug)
            ->firstOrFail();

        $os = array_key_exists($osKey = $this->searchTerm($request, 'os'), File::OS) ? $osKey : null;

        // OS filter keeps files with no OS set: manuals and specs work everywhere.
        $all = $product->driverTypes()->concat($product->files)->unique('id');
        $files = $all->filter(fn (File $f) => !$os || empty($f->os) || in_array($os, $f->os, true));

        $groups = collect(File::TYPES)
            ->map(fn ($label, $type) => $files->filter(fn (File $f) => ($f->pivot?->type ?? $f->kind) === $type)->values())
            ->filter(fn ($g) => $g->isNotEmpty());

        $availableOs = $all->flatMap(fn (File $f) => $f->os ?? [])->unique()->values();

        $guides = KbArticle::published()
            ->with('translations')
            ->whereIn('type', ['driver', 'tool', 'settings'])
            ->forProduct($product)
            ->orderBy('sort_order')
            ->limit(6)
            ->get();

        return view('support.drivers.show', compact('product', 'groups', 'os', 'availableOs', 'guides'));
    }

    public function download(Request $request, File $file): Response
    {
        abort_unless($file->file_path && Storage::disk('public')->exists($file->file_path), 404);

        $file->increment('download_count');
        DailyStats::download($request, $file->id);

        return Storage::disk('public')->download($file->file_path, $file->file_name ?: basename($file->file_path));
    }
}
