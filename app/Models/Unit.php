<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A packing unit from the admin's list: box, pallet, roll. The piece is the main unit of every product and is not here.
 *
 * @property string $code
 */
class Unit extends Model
{
    protected $fillable = ['code'];

    protected $with = ['translations'];

    public function translations(): HasMany
    {
        return $this->hasMany(UnitTranslation::class);
    }

    public function productUnits(): HasMany
    {
        return $this->hasMany(ProductUnit::class, 'unit', 'code');
    }

    public function name(?string $lang = null): string
    {
        return (string) ($this->translations->firstWhere('lang', $lang ?? app()->getLocale()) ?? $this->translations->first())?->name;
    }

    /** Short code from the English name, for product_units and the catalog feed. */
    public static function newCode(string $name): string
    {
        $base = substr(Str::slug($name, '_'), 0, 10) ?: 'unit';
        $code = $base;
        for ($i = 2; $code === 'pcs' || self::where('code', $code)->exists(); $i++) {
            $code = substr($base, 0, 10 - strlen((string) $i)).$i;
        }

        return $code;
    }
}
