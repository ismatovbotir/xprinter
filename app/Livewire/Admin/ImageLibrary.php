<?php

namespace App\Livewire\Admin;

use App\Models\Product;
use App\Models\ProductPhoto;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Admin image browser: shows product images already on the server (public disk, products/),
 * uploads new ones into the same folder, and hands the chosen paths back to the opener
 * with the `library-picked` event. Picking reuses the file; nothing is copied.
 */
class ImageLibrary extends Component
{
    use WithFileUploads;

    /** Runs on mount and on every Livewire update: route middleware only guards the first page load. */
    public function boot(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    public const DIR = 'products';
    public const PER_PAGE = 48;
    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif'];

    public bool $open = false;
    public string $search = '';
    public bool $unusedOnly = false;
    public int $limit = self::PER_PAGE;

    /** @var string[] paths chosen in this session of the modal */
    public array $selected = [];

    /** @var string[] paths the opener already has; shown as taken */
    public array $exclude = [];

    /** @var array<int,\Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $uploads = [];

    #[On('open-image-library')]
    public function show(array $exclude = []): void
    {
        $this->exclude  = array_values(array_filter($exclude, 'is_string'));
        $this->selected = [];
        $this->limit    = self::PER_PAGE;
        $this->open     = true;
    }

    public function close(): void
    {
        $this->open = false;
        $this->selected = [];
    }

    public function updatedSearch(): void     { $this->limit = self::PER_PAGE; }
    public function updatedUnusedOnly(): void { $this->limit = self::PER_PAGE; }

    public function loadMore(): void
    {
        $this->limit += self::PER_PAGE;
    }

    public function toggle(string $path): void
    {
        if (!self::isLibraryPath($path) || in_array($path, $this->exclude, true)) {
            return;
        }

        $this->selected = in_array($path, $this->selected, true)
            ? array_values(array_diff($this->selected, [$path]))
            : [...$this->selected, $path];
    }

    /** New uploads go straight into the library and are pre-selected. */
    public function updatedUploads(): void
    {
        $this->validate(['uploads.*' => ['image', 'max:4096']]);

        foreach ($this->uploads as $upload) {
            $this->selected[] = $upload->store(self::DIR, 'public');
        }

        $this->uploads = [];
        $this->search = '';
        $this->unusedOnly = false;
    }

    public function confirm(): void
    {
        $paths = array_values(array_filter($this->selected, fn ($p) => self::isLibraryPath($p)
            && Storage::disk('public')->exists($p)));

        $this->dispatch('library-picked', paths: $paths);
        $this->close();
    }

    /** Root-relative URL (/storage/...), so thumbnails work whatever host or port APP_URL says. */
    public static function publicUrl(string $path): string
    {
        return '/storage/' . ltrim($path, '/');
    }

    /** A path the picker may hand out: a plain file directly inside products/. */
    public static function isLibraryPath(string $path): bool
    {
        return (bool) preg_match('~^' . self::DIR . '/[A-Za-z0-9._-]+$~', $path)
            && in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::EXTENSIONS, true);
    }

    /** @return Collection<int,array{path:string,url:string,models:string[]}> newest first */
    private function images(): Collection
    {
        $disk = Storage::disk('public');

        $paths = collect($disk->files(self::DIR))
            ->filter(fn ($p) => self::isLibraryPath($p))
            ->sortByDesc(fn ($p) => $disk->lastModified($p))
            ->values();

        // Which models use each file (gallery photos or main photo).
        $usage = ProductPhoto::query()
            ->join('products', 'products.id', '=', 'product_photos.product_id')
            ->get(['product_photos.path', 'products.model_number'])
            ->concat(Product::whereNotNull('photo')->get(['photo as path', 'model_number']))
            ->groupBy('path')
            ->map(fn ($rows) => $rows->pluck('model_number')->unique()->values()->all());

        $term = mb_strtolower(trim($this->search));

        return $paths
            ->map(fn ($p) => ['path' => $p, 'url' => self::publicUrl($p), 'models' => $usage[$p] ?? []])
            // Fresh uploads stay visible whatever the filters say.
            ->filter(fn ($img) => in_array($img['path'], $this->selected, true) || (
                (!$this->unusedOnly || empty($img['models']))
                && ($term === '' || str_contains(mb_strtolower(basename($img['path'])), $term)
                    || collect($img['models'])->contains(fn ($m) => str_contains(mb_strtolower($m), $term)))
            ))
            ->values();
    }

    public function render()
    {
        $images = $this->open ? $this->images() : collect();

        return view('livewire.admin.image-library', [
            'images'  => $images->take($this->limit),
            'total'   => $images->count(),
        ]);
    }
}
