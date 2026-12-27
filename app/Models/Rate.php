<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * A company's own USD rate with its rounding rule (one row per company).
 * It replaces the platform rate (SiteSetting::usd_rate) until the owner removes it. Expiry only
 * reminds the owner to update it: prices stay as they are.
 */
class Rate extends Model
{
    use LogsActivity;

    /** The owner must confirm or change the rate this often. */
    public const VALID_DAYS = 3;

    public const ROUND_TO = [10, 100, 1000, 10000, 100000];

    protected $fillable = ['company_id', 'user_id', 'rate', 'type', 'round_to', 'correction', 'expires_at', 'expired_notified_at'];

    protected $casts = [
        'rate' => 'integer',
        'round_to' => 'integer',
        'correction' => 'integer',
        'expires_at' => 'datetime',
        'expired_notified_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        $refresh = fn (self $rate) => $rate->refreshShowcase();

        static::saved($refresh);
        static::deleted($refresh);
    }

    /** Recalculate this company's dollar prices on the site. */
    public function refreshShowcase(): void
    {
        \App\Services\Pricing::refreshShowcase(CompanyProduct::where('company_id', $this->company_id)->pricedInUsd());
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('rates')
            ->logOnly(['company_id', 'rate', 'round_to', 'correction', 'expires_at'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function isActive(): bool
    {
        return (bool) $this->expires_at?->isFuture();
    }

    /** Round a sum to the nearest step, then add the correction: 1 283 456 → 1 280 000 → 1 279 999. */
    public function applyRounding(float $sum): int
    {
        // A cheap item must not round down to zero.
        $rounded = max((int) round($sum / $this->round_to), 1) * $this->round_to;

        return $rounded + $this->correction;
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
