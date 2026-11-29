<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An offline subscription payment recorded by the admin (no online payments on the platform). */
class SubscriptionPayment extends Model
{
    protected $fillable = ['company_id', 'recorded_by', 'months', 'amount', 'period_from', 'period_to', 'note'];

    protected $casts = ['period_from' => 'date', 'period_to' => 'date'];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
