<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Admin's texts for one language of the PDF leaflet; see ProductDatasheet for the format of each field. */
class ProductLeaflet extends Model
{
    public const FIELDS = ['description', 'features', 'specs'];

    protected $fillable = ['product_id', 'lang', ...self::FIELDS];
}
