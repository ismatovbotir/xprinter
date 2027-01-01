<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    protected $fillable = [
        'company_id', 'user_id', 'city_id', 'name', 'postal_code', 'description', 'location',
    ];

    protected $casts = ['latitude' => 'float', 'longitude' => 'float'];

    /** latitude and longitude always follow the location field. */
    protected static function booted(): void
    {
        static::saving(function (self $address): void {
            [$address->latitude, $address->longitude] = self::point($address->location) ?? [null, null];
        });
    }

    /** "41.311158, 69.279737" => [41.311158, 69.279737]; null for text, short links and impossible values. */
    public static function point(?string $value): ?array
    {
        if (! preg_match('/^\s*(-?\d{1,2}(?:\.\d+)?)\s*,\s*(-?\d{1,3}(?:\.\d+)?)\s*$/', (string) $value, $m)) {
            return null;
        }

        return abs((float) $m[1]) <= 90 && abs((float) $m[2]) <= 180 ? [(float) $m[1], (float) $m[2]] : null;
    }

    /** The borders of Uzbekistan, roughly. Also catches longitude written first. */
    public static function inUzbekistan(?array $point): bool
    {
        return $point && $point[0] >= 37 && $point[0] <= 46 && $point[1] >= 55.9 && $point[1] <= 73.3;
    }

    /**
     * What the owner pasted => what we store: "lat, lng" when a Yandex Maps link holds a point,
     * otherwise the text as it is (short links have no coordinates and stay links).
     */
    public static function normalizeMapPoint(?string $value): ?string
    {
        $value = trim((string) $value);
        if (self::isYandexMapsLink($value)) {
            parse_str((string) parse_url($value, PHP_URL_QUERY), $query);
            // A marked point first; "ll" is only the middle of the opened map. Yandex writes longitude first.
            foreach ([$query['whatshere']['point'] ?? null, $query['poi']['point'] ?? null, $query['pt'] ?? null, $query['ll'] ?? null] as $point) {
                if (is_string($point) && preg_match('/^(-?\d{1,3}(?:\.\d+)?),(-?\d{1,2}(?:\.\d+)?)(?:,|~|$)/', $point, $m)) {
                    return round((float) $m[2], 6).', '.round((float) $m[1], 6);
                }
            }
        }

        return $value === '' ? null : $value;
    }

    private static function isYandexMapsLink(string $value): bool
    {
        return (bool) preg_match('~^https://(?:www\.)?(?:yandex\.(?:uz|ru|com|kz)/(?:maps|navi)|maps\.yandex\.(?:uz|ru|com|kz))(?:[/?]|$)~i', $value);
    }

    /** Yandex Maps link: a pin for "41.285, 69.203" (latitude first), a search for older text values. */
    public function mapUrl(): ?string
    {
        if (! $this->location) {
            return null;
        }

        if (self::isYandexMapsLink($this->location)) {
            return $this->location;
        }

        return ($point = self::point($this->location))
            ? "https://yandex.uz/maps/?pt={$point[1]},{$point[0]}&z=17&l=map"
            : 'https://yandex.uz/maps/?text='.urlencode($this->location);
    }

    /** "Toshkent · Chilonzor filiali": how a buyer and the team tell the company's locations apart. */
    public function label(): string
    {
        $city = ($this->city?->translations->firstWhere('lang', app()->getLocale()) ?? $this->city?->translations->first())?->name;

        return implode(' · ', array_unique(array_filter([$city, $this->name])));
    }

    /** Employees who work only for this location. */
    public function employees(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(User::class);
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
