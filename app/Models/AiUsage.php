<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiUsage extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'feature', 'model', 'input_tokens', 'output_tokens',
        'cache_read_tokens', 'cache_write_tokens', 'ok',
    ];

    protected $casts = ['ok' => 'boolean'];

    /** Estimated cost in USD for one row. */
    public function cost(): float
    {
        [$in, $out, $read] = AiSetting::PRICES[$this->model] ?? AiSetting::PRICES['claude-haiku-5-5'];

        return ($this->input_tokens * $in + $this->cache_write_tokens * $in * 1.25
            + $this->output_tokens * $out + $this->cache_read_tokens * $read) / 1_000_000;
    }
}
