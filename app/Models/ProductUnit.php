<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Packing of a product: how many pieces one box or pallet holds. The piece itself is the main unit and has no row.
 *
 * @property string $unit code from the units list
 * @property int $quantity
 */
class ProductUnit extends Model
{
    protected $fillable = ['unit', 'quantity'];

    protected $casts = ['quantity' => 'integer'];

    protected $with = ['type'];

    protected static function booted(): void
    {
        // A price for a box of 20 is wrong for a box of 24: dealers have to enter it again.
        static::updated(fn (self $unit) => $unit->wasChanged('quantity')
            && UnitPrice::where('product_unit_id', $unit->id)->delete());
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'unit', 'code');
    }

    /** "box" */
    public function name(): string
    {
        return mb_strtolower($this->type?->name() ?: $this->unit);
    }

    /** "1 box = 24 pcs" */
    public function label(): string
    {
        return __('parts.packing_line', ['unit' => $this->name(), 'n' => $this->quantity]);
    }
}
