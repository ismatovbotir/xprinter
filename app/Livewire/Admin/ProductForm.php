<?php

namespace App\Livewire\Admin;

use App\Models\Category;
use App\Models\PartRequest;
use App\Models\Product;
use App\Models\ProductParameterValue;
use App\Models\ProductPhoto;
use App\Models\Unit;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

class ProductForm extends Component
{
    use WithFileUploads;

    /** Runs on mount and on every Livewire update: route middleware only guards the first page load. */
    public function boot(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);
    }

    public const MIN_PHOTOS = 4;

    #[Locked]
    public ?int $productId = null;

    /** Set when the form publishes a part suggested by a dealer or the producer. */
    #[Locked]
    public ?int $partRequestId = null;

    public string $activeTab = 'basic';

    // Basic
    public string $modelNumber = '';
    public string $categoryId  = '';
    public string $slug        = '';
    public bool   $slugLocked  = false;
    public string $minPrice    = '';
    public string $videoUrl    = '';
    public bool   $isPublished = false;

    // Content (translations)
    public string $nameUz        = '';
    public string $nameRu        = '';
    public string $nameEn        = '';
    public string $descriptionUz = '';
    public string $descriptionRu = '';
    public string $descriptionEn = '';

    // SEO (optional; empty = name/description are used)
    public string $seoTitleUz       = '';
    public string $seoTitleRu       = '';
    public string $seoTitleEn       = '';
    public string $seoDescriptionUz = '';
    public string $seoDescriptionRu = '';
    public string $seoDescriptionEn = '';

    public ?string $aiMessage = null;

    // Parameters
    public array $selectedValues = [];

    /** @var array<string, string|int|null> pieces in one box / pallet; empty = not set */
    /** @var array<int, array{unit: string, quantity: string|int}> packs besides the piece */
    public array $units = [];

    /** @var array<int, string|int> printers this spare part or accessory fits */
    public array $fits = [];

    /** @var array<int, string|int> spare parts and accessories that fit this printer */
    public array $parts = [];

    /** @var array<int, string> links the form was opened with: only the changes are saved */
    #[Locked]
    public array $linkedParts = [];

    /** @var array<int, array{name: string, value: string}> the factory's spec sheet (products.specs) */
    public array $specs = [];

    /** "Name: value" lines pasted from a PDF or a table */
    public string $specsPaste = '';

    // Photos — at least MIN_PHOTOS required between existing + newly uploaded
    /** @var array<int,\Livewire\Features\SupportFileUploads\TemporaryUploadedFile> */
    public array $newPhotos = [];
    public array $existingPhotos = [];

    /** @var string[] library images (public-disk paths) chosen in the image browser; linked on save */
    public array $pickedPhotos = [];

    public function mount(?Product $product = null): void
    {
        // The content checklist opens the tab where something is missing.
        if (in_array(request()->query('tab'), ['content', 'parameters', 'specs', 'photo'], true)) {
            $this->activeTab = request()->query('tab');
        }

        if ($this->partRequestId) {
            $request = PartRequest::where('status', 'pending')->findOrFail($this->partRequestId);
            $this->categoryId = (string) $request->category_id;
            $this->modelNumber = (string) $request->article;
            $this->slug = Str::slug($this->modelNumber);
            $this->nameUz = $this->nameRu = $this->nameEn = $request->name;
            $this->descriptionUz = $this->descriptionRu = $this->descriptionEn = (string) $request->note;
            $this->fits = $request->printers()->pluck('id')->map(fn ($id) => (string) $id)->all();
            $this->pickedPhotos = [$request->photo];
        }

        if ($product && $product->exists) {
            $this->productId = $product->id;
            $this->modelNumber = $product->model_number;
            $this->categoryId  = (string) $product->category_id;
            $this->slug        = $product->slug;
            $this->slugLocked  = true;
            $this->minPrice    = $product->min_price ? (string) $product->min_price : '';
            $this->videoUrl    = (string) $product->video_url;
            $this->isPublished = $product->is_published;

            $this->existingPhotos = $product->photos()->get()
                ->map(fn(ProductPhoto $p) => ['id' => $p->id, 'url' => $p->url, 'path' => $p->path])
                ->toArray();

            foreach ($product->translations as $t) {
                $this->{'name' . ucfirst($t->lang)}        = $t->name ?? '';
                $this->{'description' . ucfirst($t->lang)} = $t->description ?? '';
                $this->{'seoTitle' . ucfirst($t->lang)}       = $t->seo_title ?? '';
                $this->{'seoDescription' . ucfirst($t->lang)} = $t->seo_description ?? '';
            }

            foreach ($product->units as $unit) {
                $this->units[] = ['unit' => $unit->unit, 'quantity' => (string) $unit->quantity];
            }
            foreach ($product->specs ?? [] as $name => $value) {
                $this->specs[] = ['name' => (string) $name, 'value' => is_array($value) ? implode(', ', $value) : (string) $value];
            }
            $this->fits = $product->fits()->pluck('products.id')->map(fn ($id) => (string) $id)->all();

            $this->parts = $this->linkedParts = $this->savedParts();

            $this->selectedValues = $product->parameterValues->pluck('id')->map(fn($id) => (string)$id)->toArray();
        }
    }

    /** @return array<string, string> code => name */
    #[Computed]
    public function unitList(): array
    {
        return Unit::orderBy('id')->get()->mapWithKeys(fn (Unit $u) => [$u->code => $u->name('uz')])->all();
    }

    /** @return array<int, string> */
    private function savedParts(): array
    {
        return Product::find($this->productId)?->fittingParts()->pluck('products.id')->map(fn ($id) => (string) $id)->all() ?? [];
    }

    /** A part was added in another browser tab: show it, and tick it if it already fits this printer. */
    public function refreshParts(): void
    {
        $new = array_diff($this->savedParts(), $this->linkedParts);
        $this->parts = array_values(array_unique([...array_map('strval', $this->parts), ...$new]));
        $this->linkedParts = [...$this->linkedParts, ...array_values($new)];
    }

    public function addUnit(): void
    {
        $this->units[] = ['unit' => '', 'quantity' => ''];
    }

    public function removeUnit(int $index): void
    {
        unset($this->units[$index]);
        $this->units = array_values($this->units);
    }

    public function updatedModelNumber(): void
    {
        if (!$this->slugLocked) {
            $this->slug = Str::slug($this->modelNumber);
        }
    }

    public function updatedNameEn(): void
    {
        if (!$this->slugLocked && !$this->modelNumber) {
            $this->slug = Str::slug($this->nameEn);
        }
    }

    public function updatedCategoryId(): void
    {
        $this->selectedValues = [];
    }

    public function addSpec(): void
    {
        $this->specs[] = ['name' => '', 'value' => ''];
    }

    public function removeSpec(int $index): void
    {
        unset($this->specs[$index]);
        $this->specs = array_values($this->specs);
    }

    /** Pasted lines: a name that is already in the table gets the new value, others are added. */
    public function pasteSpecs(): void
    {
        foreach (preg_split('/\R/u', $this->specsPaste) as $line) {
            [$name, $value] = array_map('trim', preg_split('/\t+|\s*[:：]\s*/u', trim($line), 2)) + [1 => ''];
            if ($name === '' || $value === '') {
                continue;
            }
            $index = collect($this->specs)->search(fn ($row) => mb_strtolower(trim($row['name'])) === mb_strtolower($name));
            $this->specs[$index === false ? count($this->specs) : $index] = ['name' => $index === false ? $name : $this->specs[$index]['name'], 'value' => $value];
        }
        $this->specsPaste = '';
    }

    /**
     * Rows for saving, without the empty ones; null when something is wrong.
     *
     * @return array<string, string>|null
     */
    private function cleanSpecs(): ?array
    {
        $specs = [];
        foreach (array_slice($this->specs, 0, 100) as $i => $row) {
            // The specs tab and the leaflet keep one "Name: value" per line.
            $name = trim(preg_replace('/[\s:]+/u', ' ', (string) ($row['name'] ?? '')));
            $value = trim(preg_replace('/\s+/u', ' ', (string) ($row['value'] ?? '')));
            if ($name === '' && $value === '') {
                continue;
            }
            $error = match (true) {
                $name === '' || $value === '' => 'Nomi va qiymatini kiriting.',
                mb_strlen($name) > 100 => 'Nomi 100 belgidan oshmasin.',
                mb_strlen($value) > 1000 => 'Qiymati 1000 belgidan oshmasin.',
                isset($specs[$name]) => 'Bu nom ikki marta yozilgan.',
                default => null,
            };
            if ($error) {
                $this->addError("specs.{$i}", $error);
                $this->activeTab = 'specs';

                return null;
            }
            $specs[$name] = $value;
        }

        return $specs;
    }

    /** Names the site translates, for the hints in the editor. */
    #[Computed]
    public function specNames(): array
    {
        return Product::whereNotNull('specs')->pluck('specs')->flatMap(fn ($specs) => array_keys($specs))
            ->countBy()->filter(fn ($n) => $n > 2)->sortDesc()->keys()->take(80)->sort()->values()->all();
    }

    /** Languages whose spec table was written by hand for the leaflet: it is shown instead of this one. */
    #[Computed]
    public function leafletSpecs(): string
    {
        return ! $this->productId ? '' : \App\Models\ProductLeaflet::where('product_id', $this->productId)
            ->whereNotNull('specs')->where('specs', '!=', '')->pluck('lang')->map(fn ($l) => strtoupper($l))->implode(', ');
    }

    public function setTab(string $tab): void
    {
        $this->activeTab = $tab;
    }

    public function removeNewPhoto(int $index): void
    {
        unset($this->newPhotos[$index]);
        $this->newPhotos = array_values($this->newPhotos);
    }

    public function removeExistingPhoto(int $photoId): void
    {
        $photo = ProductPhoto::find($photoId);

        if ($photo && $photo->product_id === $this->productId) {
            $photo->delete();

            // Library images can be shared between products: delete the file only when nothing uses it any more.
            $stillUsed = ProductPhoto::where('path', $photo->path)->exists()
                || Product::where('photo', $photo->path)->where('id', '!=', $this->productId)->exists();
            if (!$stillUsed) {
                Storage::disk('public')->delete($photo->path);
            }
        }

        $this->existingPhotos = array_values(array_filter(
            $this->existingPhotos,
            fn($p) => $p['id'] !== $photoId
        ));
    }

    public function totalPhotoCount(): int
    {
        return count($this->existingPhotos) + count($this->newPhotos) + count($this->pickedPhotos);
    }

    public function openImageLibrary(): void
    {
        $this->dispatch('open-image-library',
            exclude: [...array_column($this->existingPhotos, 'path'), ...$this->pickedPhotos]
        )->to(ImageLibrary::class);
    }

    #[On('library-picked')]
    public function addPickedPhotos(array $paths = []): void
    {
        $taken = array_column($this->existingPhotos, 'path');

        foreach ($paths as $path) {
            if (is_string($path) && ImageLibrary::isLibraryPath($path)
                && !in_array($path, $taken, true) && !in_array($path, $this->pickedPhotos, true)) {
                $this->pickedPhotos[] = $path;
            }
        }
        $this->resetErrorBag('newPhotos');
    }

    public function removePickedPhoto(int $index): void
    {
        unset($this->pickedPhotos[$index]);
        $this->pickedPhotos = array_values($this->pickedPhotos);
    }

    public function save(): void
    {
        $this->validate([
            'categoryId'     => ['required', 'exists:categories,id'],
            'modelNumber'    => ['required', 'string', 'max:100'],
            'slug'           => [
                'required', 'string', 'max:150', 'regex:/^[a-z0-9-]+$/',
                $this->productId
                    ? "unique:products,slug,{$this->productId}"
                    : 'unique:products,slug',
            ],
            'minPrice'       => ['nullable', 'integer', 'min:1', 'max:4000000000'],
            'videoUrl'       => ['nullable', 'url', 'max:255', 'regex:~^https://(www\.)?(youtube\.com|youtu\.be)/~'],
            'nameUz'         => ['required', 'string', 'max:255'],
            'nameRu'         => ['required', 'string', 'max:255'],
            'nameEn'         => ['required', 'string', 'max:255'],
            'descriptionUz'  => ['nullable', 'string'],
            'descriptionRu'  => ['nullable', 'string'],
            'descriptionEn'  => ['nullable', 'string'],
            'seoTitleUz'       => ['nullable', 'string', 'max:70'],
            'seoTitleRu'       => ['nullable', 'string', 'max:70'],
            'seoTitleEn'       => ['nullable', 'string', 'max:70'],
            'seoDescriptionUz' => ['nullable', 'string', 'max:170'],
            'seoDescriptionRu' => ['nullable', 'string', 'max:170'],
            'seoDescriptionEn' => ['nullable', 'string', 'max:170'],
            'newPhotos.*'    => ['nullable', 'image', 'max:2048'],
            'units'            => ['array', 'max:20'],
            'units.*.unit'     => ['required', 'distinct', 'exists:units,code'],
            'units.*.quantity' => ['required', 'integer', 'min:2', 'max:1000000'],
            'fits'           => ['array', 'max:1000'],
            'fits.*'         => ['integer'],
            'parts'          => ['array', 'max:1000'],
            'parts.*'        => ['integer'],
        ], [
            'units.*.unit.distinct' => 'Bu birlik ikki marta tanlangan.',
            'units.*.unit.*'        => 'Birlikni tanlang.',
            'units.*.quantity.*'    => '2 yoki undan katta butun son kiriting.',
        ]);

        $specs = $this->cleanSpecs();
        if ($specs === null) {
            return;
        }

        if ($this->totalPhotoCount() < $this->minPhotos()) {
            $this->addError('newPhotos', 'Kamida ' . $this->minPhotos() . ' ta rasm yuklang.');
            return;
        }

        $data = [
            'category_id'  => $this->categoryId,
            'model_number' => $this->modelNumber,
            'slug'         => $this->slug,
            'min_price'    => $this->minPrice !== '' ? (int) $this->minPrice : null,
            'video_url'    => $this->videoUrl !== '' ? $this->videoUrl : null,
            'specs'        => $specs ?: null,
            // Approving a suggested part tells its author that it is in the catalog, so it is published.
            'is_published' => $this->partRequestId ? true : $this->isPublished,
        ];

        if ($this->productId) {
            $product = Product::findOrFail($this->productId);
            $product->update($data);
        } else {
            $product = Product::create($data);
        }

        foreach (['uz', 'ru', 'en'] as $lang) {
            $product->translations()->updateOrCreate(['lang' => $lang], [
                'name'        => $this->{'name' . ucfirst($lang)},
                'description'     => $this->{'description' . ucfirst($lang)},
                'seo_title'       => $this->{'seoTitle' . ucfirst($lang)} ?: null,
                'seo_description' => $this->{'seoDescription' . ucfirst($lang)} ?: null,
            ]);
        }

        $nextSort = $product->photos()->max('sort_order') + 1;
        foreach ($this->newPhotos as $upload) {
            $product->photos()->create([
                'path'       => $upload->store('products', 'public'),
                'sort_order' => $nextSort++,
            ]);
        }

        // Library picks reuse the existing file; re-check the path since it came from the browser.
        $linked = $product->photos()->pluck('path')->all();
        foreach ($this->pickedPhotos as $path) {
            if (ImageLibrary::isLibraryPath($path) && !in_array($path, $linked, true)
                && Storage::disk('public')->exists($path)) {
                $product->photos()->create(['path' => $path, 'sort_order' => $nextSort++]);
                $linked[] = $path;
            }
        }

        $product->update(['photo' => $product->photos()->orderBy('sort_order')->value('path')]);

        $product->units()->whereNotIn('unit', array_column($this->units, 'unit'))->delete();
        foreach ($this->units as $row) {
            $product->units()->updateOrCreate(['unit' => $row['unit']], ['quantity' => (int) $row['quantity']]);
        }

        $product->fits()->sync($this->isPart() ? Product::printers()->whereIn('id', array_map('intval', $this->fits))->pluck('id')->all() : []);

        // The other side of the same link, set on the printer's page. A part has no parts of its own.
        $parts = $this->isPart() ? [] : array_map('intval', $this->parts);
        $product->fittingParts()->detach($this->isPart() ? null : array_diff(array_map('intval', $this->linkedParts), $parts));
        $product->fittingParts()->syncWithoutDetaching(Product::parts()->whereIn('id', $parts)->pluck('id')->all());

        // Sync parameter values
        ProductParameterValue::where('product_id', $product->id)->delete();
        foreach ($this->selectedValues as $valueId) {
            ProductParameterValue::create([
                'product_id'         => $product->id,
                'parameter_value_id' => (int) $valueId,
            ]);
        }

        // Units and compatibility are stored outside the products table, so its model events don't see them.
        Cache::forget('catalog.categories');
        \App\Http\Controllers\CatalogFeedController::forget();

        if ($this->partRequestId) {
            PartRequest::findOrFail($this->partRequestId)->approve($product->fresh());
        }

        session()->flash('success', "«{$this->modelNumber}» " . ($this->productId ? 'yangilandi' : "qo'shildi"));
        $this->redirect(route($this->isPart() ? 'admin.parts.index' : 'admin.products.index'), navigate: true);
    }

    /**
     * Draft names, descriptions and SEO texts in three languages from the model
     * number, category and selected parameters. Nothing is saved until "Saqlash".
     */
    public function fillWithAi(\App\Services\Ai\ContentWriter $writer): void
    {
        $this->aiMessage = null;

        if (!$writer->available()) {
            $this->aiMessage = "AI yordamchi o'chiq yoki sozlanmagan (Sozlamalar → AI yordamchi).";
            return;
        }
        if (trim($this->modelNumber) === '' || !$this->categoryId) {
            $this->aiMessage = 'Avval model raqami va kategoriyani kiriting.';
            return;
        }

        $category = Category::with('translations')->find($this->categoryId);
        $specs = \App\Models\ParameterValue::with(['translations', 'parameter.translations'])
            ->whereIn('id', array_map('intval', $this->selectedValues))
            ->get()
            ->groupBy('parameter_id')
            ->mapWithKeys(fn ($values) => [
                ($values->first()->parameter?->translations->firstWhere('lang', 'en')?->name
                    ?? $values->first()->parameter?->translations->first()?->name ?? 'Parameter')
                => $values->map(fn ($v) => $v->translations->firstWhere('lang', 'en')?->name ?? $v->translations->first()?->name)->filter()->implode(', '),
            ])
            ->all();

        try {
            $draft = $writer->product(
                $this->modelNumber,
                $category?->translations->firstWhere('lang', 'en')?->name ?? $category?->slug ?? '',
                $specs,
                ['description (uz)' => $this->descriptionUz, 'description (ru)' => $this->descriptionRu],
            );
        } catch (\App\Services\Ai\AiException $e) {
            $this->aiMessage = 'AI xatosi: ' . $e->getMessage();
            return;
        }

        foreach (['uz', 'ru', 'en'] as $lang) {
            $L = ucfirst($lang);
            $this->{"name{$L}"}           = $draft[$lang]['name'];
            $this->{"description{$L}"}    = $draft[$lang]['description'];
            $this->{"seoTitle{$L}"}       = $draft[$lang]['seo_title'];
            $this->{"seoDescription{$L}"} = $draft[$lang]['seo_description'];
        }

        $this->activeTab = 'content';
        $this->aiMessage = "AI qoralamasi tayyor. Tekshirib, \"Saqlash\" tugmasini bosing.";
    }

    /** The chosen category holds spare parts or accessories. */
    #[Computed]
    public function isPart(): bool
    {
        return $this->categoryId !== '' && in_array((int) $this->categoryId, Category::partIds(), true);
    }

    /** One picture is enough for a small part. */
    public function minPhotos(): int
    {
        return $this->isPart() ? 1 : self::MIN_PHOTOS;
    }

    #[Computed]
    public function printerGroups()
    {
        return Product::printerGroups(publishedOnly: false);
    }

    /** Accessories, then spare parts, by section: "Ehtiyot qismlar: Platalar" => [id => "model, name"]. */
    #[Computed]
    public function partGroups()
    {
        return Product::parts()->with(['translations', 'category.translations', 'category.parent.translations'])->orderBy('model_number')->get()
            ->groupBy(fn (Product $p) => ($p->category->parent ? $p->category->parent->name('uz').': ' : '').$p->category->name('uz'))
            ->sortBy(fn ($group) => [$group->first()->category->parent?->slug ?? $group->first()->category->slug, $group->first()->category->sort_order])
            ->map(fn ($group) => $group->mapWithKeys(fn (Product $p) => [$p->id => $p->model_number
                .(($name = $p->translations->firstWhere('lang', 'uz')?->name) && $name !== $p->model_number ? ", {$name}" : '')
                .($p->is_published ? '' : ' (qoralama)')]));
    }

    #[Computed]
    public function categories()
    {
        return Category::roots()->with(['translations', 'children.translations'])->get();
    }

    #[Computed]
    public function parameters()
    {
        if (!$this->categoryId) return collect();

        return Category::find($this->categoryId)
            ?->parameters()
            ->with(['translations', 'values.translations'])
            ->get() ?? collect();
    }

    #[Computed]
    public function slugExists(): bool
    {
        if (!$this->slug) return false;

        return Product::where('slug', $this->slug)
            ->when($this->productId, fn($q) => $q->where('id', '!=', $this->productId))
            ->exists();
    }

    public function render()
    {
        return view('livewire.admin.product-form');
    }
}
