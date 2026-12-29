<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * A dealer's net price for one whole box, pallet and so on, in the currency of the listing's retail price.
 *
 * @property int $retail
 * @property int|null $wholesale
 */
class UnitPrice extends Model
{
    use LogsActivity;

    protected $fillable = ['product_unit_id', 'retail', 'wholesale'];

    protected $casts = ['retail' => 'integer', 'wholesale' => 'integer'];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('prices')
            ->logOnly(['company_product_id', 'product_unit_id', 'retail', 'wholesale'])
            ->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(ProductUnit::class, 'product_unit_id');
    }
}
