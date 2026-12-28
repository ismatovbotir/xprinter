<?php

namespace App\Models;

use App\Models\Concerns\HasPicture;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property string $slug
 * @property int|null $parent_id
 * @property int $sort_order
 * @property int $products_count
 */
class Category extends Model
{
    use HasPicture;

    /** Root categories (and their subcategories) with things for printers, not printers. Slugs can't be edited in the panel. */
    public const PART_ROOTS = ['accessories', 'spare-parts'];

    protected $fillable = ['slug', 'parent_id', 'sort_order', 'icon', 'image'];

    public function isPart(): bool
    {
        return in_array($this->slug, self::PART_ROOTS, true) || in_array($this->parent?->slug, self::PART_ROOTS, true);
    }

    /** @return int[] */
    public static function partIds(): array
    {
        $roots = static::whereIn('slug', self::PART_ROOTS)->pluck('id');

        return $roots->merge(static::whereIn('parent_id', $roots)->pluck('id'))->all();
    }

    /** Products whose primary category is this one. */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /** Products additionally listed here (a model can sit in several categories). */
    public function listedProducts(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'category_product');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('sort_order')->orderBy('id');
    }

    public function scopeRoots(Builder $query): Builder
    {
        return $query->whereNull('parent_id')->orderBy('sort_order')->orderBy('id');
    }

    /** This category id plus its direct children (the tree is two levels deep). */
    public function selfAndChildIds(): array
    {
        return array_merge([$this->id], $this->children()->pluck('id')->all());
    }

    /**
     * Root categories with their children and product counts, cached as 'catalog.categories'.
     * A count covers the category, its subcategories and extra listings (category_product),
     * each published product counted once.
     */
    public static function tree(): Collection
    {
        return Cache::remember('catalog.categories', 3600, function () {
            $all = static::with('translations')->orderBy('sort_order')->orderBy('id')->get();

            $byCategory = DB::table('products')->where('is_published', true)->select('category_id', 'id as product_id')->get()
                ->concat(DB::table('category_product')->join('products', 'products.id', '=', 'category_product.product_id')
                    ->where('products.is_published', true)->select('category_product.category_id', 'category_product.product_id')->get())
                ->groupBy('category_id')
                ->map(fn ($rows) => $rows->pluck('product_id'));

            foreach ($all as $category) {
                $category->setRelation('children', $all->where('parent_id', $category->id)->values());
            }
            foreach ($all as $category) {
                $ids = collect($byCategory[$category->id] ?? []);
                foreach ($category->children as $child) {
                    $ids = $ids->merge($byCategory[$child->id] ?? []);
                }
                $category->products_count = $ids->unique()->count();
            }

            return $all->whereNull('parent_id')->values();
        });
    }

    public function name(?string $lang = null): string
    {
        $lang ??= app()->getLocale();

        return $this->translations->firstWhere('lang', $lang)?->name
            ?? $this->translations->firstWhere('lang', 'uz')?->name
            ?? $this->slug;
    }

    public function parameters(): BelongsToMany
    {
        return $this->belongsToMany(Parameter::class, 'category_parameters')
            ->withPivot('sort_order', 'is_variant')
            ->orderByPivot('sort_order');
    }

    public function translation(): HasOne
    {
        return $this->hasOne(CategoryTranslation::class)->where('lang', app()->getLocale());
    }

    public function translations(): HasMany
    {
        return $this->hasMany(CategoryTranslation::class);
    }
}
