<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Claude assistant settings (single row). The API key is not stored here:
 * it is read only from .env (ANTHROPIC_API_KEY).
 */
class AiSetting extends Model
{
    /** Models the admin can pick, cheapest first. */
    public const MODELS = [
        'claude-haiku-5-5' => 'Claude Haiku 5.5 — tez va arzon (tavsiya)',
        'claude-sonnet-5-5' => 'Claude Sonnet 5.5 — sifatliroq matn',
        'claude-opus-5-5' => 'Claude Opus 5.5 — eng kuchli, qimmatroq',
    ];

    /** USD per million tokens: [input, output, cache read]. Estimates for the overview only. */
    public const PRICES = [
        'claude-haiku-5-5' => [0.10, 0.50, 0.01],
        'claude-sonnet-5-5' => [2.00, 10.00, 0.10],
        'claude-opus-5-5' => [4.00, 20.00, 0.20],
    ];

    protected $fillable = [
        'enabled', 'model', 'bot_telegram', 'bot_web',
        'content_tools', 'bot_instructions', 'daily_limit',
        'daily_budget_usd', 'customer_daily_messages',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'bot_telegram' => 'boolean',
        'bot_web' => 'boolean',
        'content_tools' => 'boolean',
        'daily_limit' => 'integer',
        'daily_budget_usd' => 'float',
        'customer_daily_messages' => 'integer',
    ];

    public static function current(): self
    {
        return Cache::rememberForever('ai_settings', fn () => static::query()->firstOrCreate(['id' => 1]));
    }

    public static function forgetCache(): void
    {
        Cache::forget('ai_settings');
    }

    public function resolvedKey(): ?string
    {
        return config('services.anthropic.key') ?: null;
    }
}
