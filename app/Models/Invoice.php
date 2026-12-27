<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A bill for the subscription. A company has at most one open bill (see App\Services\Billing).
 *
 * @property string $status open | paid | cancelled
 */
class Invoice extends Model
{
    protected $fillable = ['number', 'company_id', 'payment_id', 'months', 'amount', 'status', 'due_on'];

    protected $casts = ['due_on' => 'date', 'months' => 'integer', 'amount' => 'integer'];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function isOverdue(): bool
    {
        return $this->status === 'open' && $this->due_on->lt(today());
    }
}
