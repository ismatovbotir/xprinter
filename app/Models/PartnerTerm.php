<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

/** One version of the partnership terms. Published versions are immutable. */
class PartnerTerm extends Model
{
    protected $fillable = ['version', 'status', 'changes', 'published_at'];

    protected $casts = ['published_at' => 'datetime'];

    public function translations(): HasMany
    {
        return $this->hasMany(PartnerTermTranslation::class);
    }

    public function agreements(): HasMany
    {
        return $this->hasMany(CompanyAgreement::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')->whereNotNull('published_at');
    }

    /** The version dealers must accept now; null when nothing is published yet. */
    public static function current(): ?self
    {
        $id = Cache::rememberForever('partner_terms:current', fn () => static::published()->latest('published_at')->latest('id')->value('id') ?? 0);

        return $id ? static::with('translations')->find($id) : null;
    }

    public static function forgetCache(): void
    {
        Cache::forget('partner_terms:current');
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    /** Translation for the current locale, falling back to Uzbek, then any. */
    public function t(?string $lang = null): ?PartnerTermTranslation
    {
        $lang ??= app()->getLocale();

        return $this->translations->firstWhere('lang', $lang)
            ?? $this->translations->firstWhere('lang', 'uz')
            ?? $this->translations->first();
    }

    public function publish(): void
    {
        $this->update(['status' => 'published', 'published_at' => now()]);
        static::forgetCache();
    }
}
