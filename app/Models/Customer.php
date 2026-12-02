<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A buyer who left contacts in the site chat or Telegram bot. One row per phone.
 *
 * @property int $id
 * @property string $first_name
 * @property string|null $last_name
 * @property string $phone
 * @property int|null $region_id
 * @property string|null $telegram_chat_id
 */
class Customer extends Model
{
    public const COOKIE = 'xp_visitor';
    public const COOKIE_MINUTES = 60 * 24 * 365;

    protected $fillable = [
        'first_name', 'last_name', 'phone', 'country_id', 'region_id', 'lang', 'source',
        'telegram_chat_id', 'phone_verified', 'consent_at', 'last_seen_at',
    ];

    protected $hidden = ['token_hash'];

    protected $casts = [
        'phone_verified' => 'boolean',
        'consent_at' => 'datetime',
        'last_seen_at' => 'datetime',
    ];

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function fullName(): string
    {
        return trim($this->first_name.' '.$this->last_name);
    }

    /** New random token for the browser cookie; only its hash is stored. */
    public function issueToken(): string
    {
        $token = Str::random(48);
        $this->forceFill(['token_hash' => hash('sha256', $token)])->save();

        return $token;
    }

    public static function findByToken(?string $token): ?self
    {
        if (! is_string($token) || strlen($token) !== 48) {
            return null;
        }

        return static::where('token_hash', hash('sha256', $token))->first();
    }

    /** "+998 90 123-45-67", "90 123 45 67", "901234567" → "+998901234567". Other countries: "+" and digits. */
    public static function normalizePhone(string $phone, bool $uzbekistan = true): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        if ($uzbekistan) {
            if (strlen($digits) === 9) {
                $digits = '998'.$digits;
            }

            return '+'.$digits;
        }

        return '+'.$digits;
    }

    public static function validUzPhone(string $normalized): bool
    {
        return (bool) preg_match('/^\+998\d{9}$/', $normalized);
    }
}
