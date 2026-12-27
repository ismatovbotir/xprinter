<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Packing of a product: how many pieces one box or pallet holds. The piece itself is the main unit and has no row.
 *
 * @property string $unit
 * @property int $quantity
 */
class ProductUnit extends Model
{
    /** From small to large. */
    public const UNITS = ['box', 'pallet'];

    protected $fillable = ['unit', 'quantity'];

    protected $casts = ['quantity' => 'integer'];
}
