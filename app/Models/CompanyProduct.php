<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class CompanyProduct extends Model
{
    use LogsActivity;

    protected $fillable = ['company_id', 'product_id', 'is_available', 'quantity'];

    protected $casts = [
        'is_available' => 'boolean',
        'showcase_price' => 'integer',   // what buyers see, in sum; set only by Pricing::refreshShowcase()
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('assortiment')
            ->logOnly(['company_id', 'product_id', 'is_available', 'quantity'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function prices(): HasMany
    {
        return $this->hasMany(Price::class);
    }

    /** Prices for a whole box, pallet and so on; optional. */
    public function unitPrices(): HasMany
    {
        return $this->hasMany(UnitPrice::class);
    }

    public function scopePricedInUsd($query)
    {
        return $query->whereHas('prices', fn ($q) => $q->where('type', 'retail')->where('currency', 'usd'));
    }

    public function variantValues(): HasMany
    {
        return $this->hasMany(CompanyProductParameterValue::class);
    }

    /** "USB + LAN": tells the company's versions of one model apart. Empty for a model without such options. */
    public function version(): string
    {
        $lang = app()->getLocale();

        return $this->variantValues->reject(fn ($v) => $v->parameter?->is_tag)
            ->map(fn ($v) => ($v->parameterValue?->translations->firstWhere('lang', $lang) ?? $v->parameterValue?->translations->first())?->name)
            ->filter()->implode(', ');
    }

    public function retailPrice()
    {
        return $this->prices()->where('type', 'retail')->first();
    }

    public function wholesalePrice()
    {
        return $this->prices()->where('type', 'wholesale')->first();
    }
}
