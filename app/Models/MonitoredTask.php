<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** The last run of a background task. Written by App\Services\TaskMonitor. */
class MonitoredTask extends Model
{
    protected $fillable = ['name', 'seen_at', 'started_at', 'ok_at', 'failed_at', 'seconds', 'error'];

    protected $casts = [
        'seen_at' => 'datetime', 'started_at' => 'datetime', 'ok_at' => 'datetime', 'failed_at' => 'datetime', 'seconds' => 'float',
    ];

    /** The latest result was an error. */
    public function isFailing(): bool
    {
        return $this->failed_at !== null && ($this->ok_at === null || $this->failed_at->gt($this->ok_at));
    }
}
