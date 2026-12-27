<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

class File extends Model
{
    protected $table = 'files';

    /** How a file is linked to a product (product_file.type), in the order Drivers & Tools shows the groups. */
    public const TYPES = [
        'driver'   => 'Driver',
        'utility'  => 'Utility',
        'sdk'      => 'SDK',
        'firmware' => 'Firmware',
        'manual'   => 'Manual',
        'spec'     => 'Spec',
        'other'    => 'Other',
    ];

    public const OS = [
        'windows' => 'Windows',
        'macos'   => 'macOS',
        'linux'   => 'Linux',
        'android' => 'Android',
        'ios'     => 'iOS',
    ];

    /** Driver types (/admin/drivers); keys match TYPES so both show in the same groups. */
    public const KINDS = ['driver', 'utility'];

    public const PRINTER_TYPES = ['receipt', 'label', 'all'];

    protected $fillable = [
        'name', 'kind', 'printer_type', 'file_updated_at', 'description', 'file_path', 'file_name',
        'file_size', 'file_type', 'version', 'os',
    ];

    protected $casts = [
        'os'             => 'array',
        'download_count' => 'integer',
        'file_updated_at' => 'datetime',
    ];

    /** Entries made in /admin/drivers, as opposed to older files linked to single products. */
    public function scopeDriverTypes(Builder $query): Builder
    {
        return $query->whereNotNull('kind');
    }

    /** A driver type may be created before its file; only those with a file are public. */
    public function scopeReady(Builder $query): Builder
    {
        return $query->whereNotNull('file_path');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_file')
            ->withPivot('type', 'language', 'sort_order')
            ->withTimestamps();
    }

    public function getUrlAttribute(): ?string
    {
        return $this->file_path ? Storage::disk('public')->url($this->file_path) : null;
    }

    /** Public link that counts the download, then serves the file. */
    public function getDownloadUrlAttribute(): string
    {
        return route('support.drivers.download', $this);
    }

    /** OS labels for display, e.g. ['Windows', 'Linux']. */
    public function osLabels(): array
    {
        return array_values(array_intersect_key(self::OS, array_flip($this->os ?? [])));
    }

    public function getSizeFormattedAttribute(): string
    {
        if (!$this->file_size) return '—';
        $kb = $this->file_size / 1024;
        if ($kb < 1024) return round($kb, 1) . ' KB';
        return round($kb / 1024, 1) . ' MB';
    }
}
