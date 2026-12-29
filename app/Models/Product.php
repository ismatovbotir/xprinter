<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    protected $fillable = ['category_id', 'slug', 'model_number', 'is_published', 'min_price', 'photo', 'video_url', 'source_url', 'specs'];

    protected $casts = ['specs' => 'array', 'is_published' => 'boolean'];

    /** A new product is a draft until the admin publishes it. */
    protected $attributes = ['is_published' => false];

    protected static function booted(): void
    {
        static::saved(function (self $product) {
            if ($product->wasChanged('is_published')) {
                self::forgetPublicCaches();
                if (auth()->check()) {
                    activity('products')->causedBy(auth()->user())->performedOn($product)
                        ->log($product->is_published ? 'published' : 'unpublished');
                }
            } elseif ($product->wasRecentlyCreated && $product->is_published) {
                self::forgetPublicCaches();
            }
        });
        static::deleted(fn () => self::forgetPublicCaches());
    }

    /** Lists that are kept in cache for a while: a hidden product must leave them at once. */
    public static function forgetPublicCaches(): void
    {
        Cache::forget('home.featured');
        Cache::forget('sitemap.xml');
        \App\Http\Controllers\HomeController::forgetShowcase();
        foreach (['uz', 'ru', 'en'] as $lang) {
            Cache::forget("chatbot:products:{$lang}");
        }
    }

    /** What visitors, dealers and other systems see. Admin pages and serial numbers use every product. */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('products.is_published', true);
    }

    /** Models found by what the person typed; see ProductSearch. */
    public function scopeSearch(Builder $query, string $term, bool $publishedOnly = true): Builder
    {
        $ids = $term === '' ? null : \App\Services\ProductSearch::ids($term, $publishedOnly);

        return $ids === null ? $query : $query->whereIn('products.id', $ids);
    }

    /** The page of a draft opens for the admin only, as a preview. */
    public function visibleTo(?User $user): bool
    {
        return $this->is_published || ($user?->isAdmin() ?? false);
    }

    /** Extra categories the model is listed in, besides its primary one. */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_product');
    }

    /** Some dealer on the site sells it, even if it is out of stock now. */
    public function hasSeller(): bool
    {
        return $this->companyProducts()->whereHas('company', fn ($q) => $q->listed())->exists();
    }

    /** Printers without a value for some parameter of their category. Tags (color) and filters like industry, which fit only some models, don't count; neither do yes/no ones: not ticked means the model doesn't have it. */
    public function scopeMissingSpecs(Builder $query): Builder
    {
        return $query->printers()->whereExists(fn ($q) => $q->from('category_parameters as cp')
            ->join('parameters', 'parameters.id', '=', 'cp.parameter_id')->where('parameters.is_tag', false)->where('parameters.type', '!=', 'boolean')->where(fn ($q) => $q->where('parameters.is_filter', false)->orWhereNotNull('parameters.filter_split'))
            ->whereColumn('cp.category_id', 'products.category_id')
            ->whereNotExists(fn ($v) => $v->from('product_parameter_values as ppv')
                ->join('parameter_values as pv', 'pv.id', '=', 'ppv.parameter_value_id')
                ->whereColumn('ppv.product_id', 'products.id')->whereColumn('pv.parameter_id', 'cp.parameter_id')));
    }

    /** Names of those parameters. Expects category.parameters.translations and parameterValues. */
    public function missingSpecNames(): string
    {
        return $this->category->parameters->where('is_tag', false)->where('type', '!=', 'boolean')->reject(fn ($p) => $p->is_filter && ! $p->filter_split)
            ->whereNotIn('id', $this->parameterValues->pluck('parameter_id'))->map->name()->implode(', ');
    }

    /** Without spare parts and accessories. */
    public function scopePrinters(Builder $query): Builder
    {
        return $query->whereNotIn('products.category_id', Category::partIds());
    }

    /** Only spare parts and accessories. */
    public function scopeParts(Builder $query): Builder
    {
        return $query->whereIn('products.category_id', Category::partIds());
    }

    /** Models that dealers have right now come first, those with more dealers on top. */
    /** By the lowest price buyers see now ("from X"); models without a price go last. */
    public function scopeCheapestFirst(Builder $query): Builder
    {
        $from = fn () => CompanyProduct::selectRaw('min(showcase_price)')
            ->whereColumn('product_id', 'products.id')
            ->where('is_available', true)
            ->whereHas('company', fn ($q) => $q->listed());

        return $query->orderByRaw('('.$from()->toRawSql().') is null')->orderBy($from());
    }

    public function scopeSellingFirst(Builder $query): Builder
    {
        return $query->orderByDesc(CompanyProduct::selectRaw('count(distinct company_id)')
            ->whereColumn('product_id', 'products.id')
            ->where('is_available', true)
            ->whereHas('company', fn ($q) => $q->listed()));
    }

    /** Printers for the "fits" picker: catalog section name in the current language => [id => model]. */
    public static function printerGroups(bool $publishedOnly = true): \Illuminate\Support\Collection
    {
        return static::printers()->when($publishedOnly, fn ($q) => $q->published())->with('category.translations')->orderBy('model_number')->get(['id', 'model_number', 'category_id'])
            ->groupBy(fn (self $p) => $p->category->name())->sortKeys()
            ->map(fn ($group) => $group->pluck('model_number', 'id'));
    }

    /** The photo file exists and is a picture, not the tiny placeholder early models were loaded with (about 3 KB). */
    public function hasRealPhoto(): bool
    {
        $disk = Storage::disk('public');

        return $this->photo && $disk->exists($this->photo) && $disk->size($this->photo) >= 6000;
    }

    /** Printers before spare parts and accessories; combine with another order. */
    public function scopePrintersFirst(Builder $query): Builder
    {
        $ids = implode(',', array_map('intval', Category::partIds()) ?: [0]);

        return $query->orderByRaw("CASE WHEN products.category_id IN ({$ids}) THEN 1 ELSE 0 END");
    }

    /** A spare part or an accessory. */
    public function isPart(): bool
    {
        return (bool) $this->category?->isPart();
    }

    /** Printers this part fits. */
    public function fits(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'product_fits', 'part_id', 'printer_id')->orderBy('model_number');
    }

    /** Spare parts and accessories for this printer. */
    public function fittingParts(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'product_fits', 'printer_id', 'part_id')->orderBy('model_number');
    }

    public function units(): HasMany
    {
        return $this->hasMany(ProductUnit::class)->orderBy('quantity');
    }

    /** "1 box = 24 pcs, 1 pallet = 480 pcs", or null. */
    public function packing(): ?string
    {
        return $this->units->map(fn (ProductUnit $u) => $u->label())->implode(', ') ?: null;
    }

    /** Products in any of the given categories — primary or additional listing. */
    public function scopeInCategories(Builder $query, array $categoryIds): Builder
    {
        return $query->where(fn (Builder $q) => $q
            ->whereIn('category_id', $categoryIds)
            ->orWhereHas('categories', fn (Builder $c) => $c->whereIn('categories.id', $categoryIds)));
    }

    /** YouTube video id from video_url (watch, youtu.be, embed or shorts links). */
    public function youtubeId(): ?string
    {
        return $this->video_url && preg_match('~(?:youtu\.be/|v=|embed/|shorts/)([A-Za-z0-9_-]{6,})~', $this->video_url, $m)
            ? $m[1] : null;
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function parameterValues(): BelongsToMany
    {
        return $this->belongsToMany(ParameterValue::class, 'product_parameter_values');
    }

    /** Options that make a separate version with its own price (interface). Colors are tags: they make none. */
    public function versionParameters(): \Illuminate\Support\Collection
    {
        return $this->category->parameters->filter(fn ($p) => $p->pivot->is_variant && ! $p->is_tag)->values();
    }

    public function companyProducts(): HasMany
    {
        return $this->hasMany(CompanyProduct::class);
    }

    public function translation(): HasOne
    {
        return $this->hasOne(ProductTranslation::class)->where('lang', app()->getLocale());
    }

    public function translations(): HasMany
    {
        return $this->hasMany(ProductTranslation::class);
    }

    /** Admin's texts for the PDF leaflet, one row per language. */
    public function leaflets(): HasMany
    {
        return $this->hasMany(ProductLeaflet::class);
    }

    public function serials(): HasMany
    {
        return $this->hasMany(ProductSerial::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(ProductPhoto::class)->orderBy('sort_order');
    }

    /**
     * Parameter rows for the product page, in the category's sort order. Each row is
     * ['parameter' => Parameter, 'values' => Collection<ParameterValue>, 'variant' => bool];
     * variant rows are options a seller picks per listing, not specs of every unit.
     * Expects parameterValues.parameter and category.parameters to be loaded.
     */
    public function parameterRows(): \Illuminate\Support\Collection
    {
        $catParams = $this->category?->parameters->keyBy('id') ?? collect();

        return $this->parameterValues
            ->groupBy('parameter_id')
            ->map(fn ($values, $parameterId) => [
                'parameter' => $values->first()->parameter,
                'values'    => $values->sortBy('id')->values(),
                'variant'   => (bool) $catParams->get($parameterId)?->pivot->is_variant,
                // Parameters no longer attached to the category go last.
                'sort'      => [$catParams->has($parameterId) ? 0 : 1, (int) $catParams->get($parameterId)?->pivot->sort_order, (int) $parameterId],
            ])
            ->sortBy('sort')
            ->values();
    }

    /** Factory specs for the public page, without the factory's warranty term: ours counts from the production date. */
    public function publicSpecs(): array
    {
        return array_filter($this->specs ?? [], fn ($key) => stripos((string) $key, 'warranty') === false, ARRAY_FILTER_USE_KEY);
    }

    /** "receipt" or "label", from the category or its parent; null for the rest (kiosk, A4…). */
    public function printerType(): ?string
    {
        foreach ([$this->category?->slug, $this->category?->parent?->slug] as $slug) {
            if ($slug && ! str_starts_with($slug, 'consumer') && preg_match('/receipt|label/', $slug, $m)) {
                return $m[0];
            }
        }

        return null;
    }

    /** Drivers and tools uploaded for this kind of printer (/admin/drivers). */
    public function driverTypes(): \Illuminate\Support\Collection
    {
        if ($this->isPart()) {
            return collect();
        }

        return File::driverTypes()->ready()
            ->whereIn('printer_type', array_filter([$this->printerType(), 'all']))
            ->orderBy('name')->get();
    }

    public function files(): BelongsToMany
    {
        return $this->belongsToMany(\App\Models\File::class, 'product_file')
            ->withPivot('type', 'language', 'sort_order')
            ->orderByPivot('sort_order')
            ->withTimestamps();
    }
}
