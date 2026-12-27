<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    protected $fillable = [
        'company_id', 'user_id', 'city_id', 'name', 'postal_code', 'description', 'location',
    ];

    /** Yandex Maps link: a pin for "41.285, 69.203" (latitude first), a search for older text values. */
    public function mapUrl(): ?string
    {
        if (! $this->location) {
            return null;
        }

        return preg_match('/^\s*(-?\d{1,2}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)\s*$/', $this->location, $m)
            ? "https://yandex.uz/maps/?pt={$m[2]},{$m[1]}&z=17&l=map"
            : 'https://yandex.uz/maps/?text='.urlencode($this->location);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }
}
