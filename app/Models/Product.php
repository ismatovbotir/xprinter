<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Product extends Model
{
    protected $fillable = ['category_id', 'slug', 'model_number', 'min_price', 'photo', 'video_url', 'source_url', 'specs'];

    protected $casts = ['specs' => 'array'];

    /** Extra categories the model is listed in, besides its primary one. */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_product');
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

    /** The manufacturer's download page, searched by this model ("XP-S300N / XP-S200N" → the first one). */
    public function officialDownloadsUrl(): string
    {
        $model = trim(explode('/', $this->model_number)[0]);

        return config('services.xprinter.model_downloads_url').'?name='.rawurlencode($model);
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
