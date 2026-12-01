<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\File;
use App\Models\KbArticle;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Public Drivers & Tools: /support/drivers — find a model, download its drivers, utilities, SDK, firmware and manuals.
 * Files live in the admin library (files) and are linked to models through product_file.
 */
class DriverController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));

        // Top-level category tabs, only those with at least one model that has files.
        $tabs = Category::tree()
            ->filter(fn (Category $root) => Product::whereHas('files')->inCategories($root->selfAndChildIds())->exists())
            ->values();

        $active = $request->filled('category') ? $tabs->firstWhere('slug', $request->query('category')) : null;

        $products = Product::with(['translations', 'category.translations'])
            ->whereHas('files')
            ->withCount('files')
            ->when($active, fn (Builder $b) => $b->inCategories($active->selfAndChildIds()))
            ->when($q !== '', fn (Builder $b) => $b->where(fn (Builder $w) => $w
                ->where('model_number', 'like', "%{$q}%")
                ->orWhereHas('translations', fn (Builder $t) => $t->where('name', 'like', "%{$q}%"))))
            ->orderBy('model_number')
            ->paginate(24)
            ->withQueryString();

        $popular = File::whereHas('products')
            ->with('products')
            ->where('download_count', '>', 0)
            ->orderByDesc('download_count')
            ->limit(6)
            ->get();

        return view('support.drivers.index', compact('q', 'tabs', 'active', 'products', 'popular'));
    }

    public function show(Request $request, string $slug): View
    {
        $product = Product::with(['translations', 'category.translations', 'files'])
            ->where('slug', $slug)
            ->firstOrFail();

        $os = array_key_exists((string) $request->query('os'), File::OS) ? $request->query('os') : null;

        // OS filter keeps files with no OS set: manuals and specs work everywhere.
        $files = $product->files->filter(fn (File $f) => !$os || empty($f->os) || in_array($os, $f->os, true));

        $groups = collect(File::TYPES)
            ->map(fn ($label, $type) => $files->filter(fn (File $f) => $f->pivot->type === $type)->values())
            ->filter(fn ($g) => $g->isNotEmpty());

        $availableOs = collect($product->files)->flatMap(fn (File $f) => $f->os ?? [])->unique()->values();

        $guides = KbArticle::published()
            ->with('translations')
            ->whereIn('type', ['driver', 'tool', 'settings'])
            ->forProduct($product)
            ->orderBy('sort_order')
            ->limit(6)
            ->get();

        return view('support.drivers.show', compact('product', 'groups', 'os', 'availableOs', 'guides'));
    }

    public function download(File $file): Response
    {
        abort_unless($file->file_path && Storage::disk('public')->exists($file->file_path), 404);

        $file->increment('download_count');

        return Storage::disk('public')->download($file->file_path, $file->file_name ?: basename($file->file_path));
    }
}
