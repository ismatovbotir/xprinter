<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Banner extends Model
{
    protected $fillable = [
        'title', 'subtitle', 'button_text', 'button_link',
        'image', 'is_active', 'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? Storage::disk('public')->url($this->image) : null;
    }

    /** The button's address if it is a site path or a web URL; anything else (javascript:…) is dropped. */
    public function getSafeLinkAttribute(): ?string
    {
        return preg_match('~^(/(?!/)|https?://)~i', (string) $this->button_link) ? $this->button_link : null;
    }

    public static function active()
    {
        return static::where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }
}
