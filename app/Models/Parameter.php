<?php

namespace App\Models;

use App\Models\Concerns\HasPicture;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Parameter extends Model
{
    use HasPicture;

    public const TYPES = ['string', 'integer', 'boolean'];

    /** is_tag: a dealer may tick several values or none (color); otherwise a dealer option is one of the list. is_filter: buyers filter the catalog by its values (work environment). filter_split: see CatalogFilters. */
    protected $fillable = ['type', 'is_tag', 'is_filter', 'filter_split', 'icon', 'image'];

    protected $casts = ['is_tag' => 'boolean', 'is_filter' => 'boolean'];

    public function values(): HasMany
    {
        return $this->hasMany(ParameterValue::class);
    }

    /** "Yes" of a yes/no parameter; the panel creates its two values by itself. */
    public function yesValueId(): ?int
    {
        return $this->values()->whereHas('translations', fn ($q) => $q->where('lang', 'en')->where('name', 'Yes'))->value('id');
    }

    public function name(): string
    {
        return ($this->translations->firstWhere('lang', app()->getLocale()) ?? $this->translations->firstWhere('lang', 'uz'))?->name ?? '';
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_parameters')->withPivot('sort_order', 'is_variant');
    }

    public function translation(): HasOne
    {
        return $this->hasOne(ParameterTranslation::class)->where('lang', app()->getLocale());
    }

    public function translations(): HasMany
    {
        return $this->hasMany(ParameterTranslation::class);
    }
}
