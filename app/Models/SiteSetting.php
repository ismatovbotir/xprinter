<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SiteSetting extends Model
{
    public const WEEK_DAYS = [
        'mon' => ['uz' => 'Dush', 'schema' => 'Monday'],
        'tue' => ['uz' => 'Sesh', 'schema' => 'Tuesday'],
        'wed' => ['uz' => 'Chor', 'schema' => 'Wednesday'],
        'thu' => ['uz' => 'Pay',  'schema' => 'Thursday'],
        'fri' => ['uz' => 'Juma', 'schema' => 'Friday'],
        'sat' => ['uz' => 'Shan', 'schema' => 'Saturday'],
        'sun' => ['uz' => 'Yak',  'schema' => 'Sunday'],
    ];

    protected $fillable = [
        'phone',
        'telegram',
        'whatsapp',
        'email',
        'address',
        'work_days',
        'work_time_from',
        'work_time_to',
        'usd_rate',
        'usd_rate_checked_at',
        'subscription_price',
        'payment_details',
        'notify_telegram',
        'notify_mail',
    ];

    public const USD_RATE_MIN = 1000;

    public const USD_RATE_MAX = 1000000;

    protected $casts = [
        'work_days' => 'array',
        'subscription_price' => 'integer',
        'usd_rate_checked_at' => 'datetime',
        'notify_telegram' => 'boolean',
        'notify_mail' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $settings) {
            if ($settings->isDirty('usd_rate')) {
                $settings->usd_rate_checked_at = now();
            }
        });

        static::saved(function (self $settings) {
            if ($settings->wasChanged('usd_rate') || ($settings->wasRecentlyCreated && $settings->usd_rate)) {
                static::forgetCache();
                activity('rates')->causedBy(auth()->user())->performedOn($settings)
                    ->withProperties(['usd_rate' => $settings->usd_rate])->log('platform rate changed');
                // Companies with their own rate get the same value back.
                \App\Services\Pricing::refreshShowcase(CompanyProduct::query()->pricedInUsd());
                \App\Services\Ai\SalesAssistant::forgetCache();
            }
        });
    }

    public static function current(): self
    {
        return Cache::rememberForever('site_settings', fn() => static::query()->firstOrCreate(['id' => 1]));
    }

    /** @param 'telegram'|'mail' $channel switched on by the super admin; both are off on a new site */
    public static function notifies(string $channel): bool
    {
        return (bool) static::current()->{"notify_{$channel}"};
    }

    /** Text that mentions Telegram messages, or its "_plain" version while the super admin keeps them switched off. */
    public static function telegramText(string $key): string
    {
        return __(static::notifies('telegram') ? $key : "{$key}_plain");
    }

    /** UZS per month: set on the billing page, otherwise the default from config. */
    public function subscriptionPrice(): int
    {
        return $this->subscription_price ?: config('subscription.monthly_price');
    }

    /** Save the platform rate; the same value again only records that it was checked. */
    public static function saveUsdRate(int $rate): void
    {
        static::query()->firstOrCreate(['id' => 1])->update(['usd_rate' => $rate, 'usd_rate_checked_at' => now()]);
        static::forgetCache();
    }

    /** "12 850" → 12850; null when it is not a whole number in the allowed range. */
    public static function parseUsdRate(?string $text): ?int
    {
        $digits = preg_replace('/\s+/u', '', (string) $text);
        $rate = ctype_digit($digits) && strlen($digits) < 10 ? (int) $digits : 0;

        return $rate >= self::USD_RATE_MIN && $rate <= self::USD_RATE_MAX ? $rate : null;
    }

    public static function forgetCache(): void
    {
        Cache::forget('site_settings');
    }

    public function getTelegramUrlAttribute(): ?string
    {
        return $this->telegram ? 'https://t.me/' . ltrim($this->telegram, '@') : null;
    }

    public function getWhatsappUrlAttribute(): ?string
    {
        return $this->whatsapp ? 'https://wa.me/' . preg_replace('/\D/', '', $this->whatsapp) : null;
    }

    /** Human-readable "Dush–Juma 9:00–18:00" style summary, grouping consecutive selected days. */
    public function getWorkTimeDisplayAttribute(): ?string
    {
        $days = $this->workDaysLabel();

        if (!$days) {
            return null;
        }

        if (!$this->work_time_from || !$this->work_time_to) {
            return $days;
        }

        return "{$days} {$this->work_time_from}–{$this->work_time_to}";
    }

    /** Selected days mapped to schema.org day names, in week order — for openingHoursSpecification. */
    public function getWorkDaysSchemaAttribute(): array
    {
        $order = array_keys(self::WEEK_DAYS);

        return array_map(
            fn($day) => self::WEEK_DAYS[$day]['schema'],
            array_values(array_intersect($order, $this->work_days ?? []))
        );
    }

    private function workDaysLabel(): ?string
    {
        $order = array_keys(self::WEEK_DAYS);
        $selected = array_values(array_intersect($order, $this->work_days ?? []));

        if (empty($selected)) {
            return null;
        }

        $ranges = [];
        $start = $prev = array_search($selected[0], $order);

        foreach (array_slice($selected, 1) as $day) {
            $idx = array_search($day, $order);
            if ($idx === $prev + 1) {
                $prev = $idx;
                continue;
            }
            $ranges[] = [$start, $prev];
            $start = $prev = $idx;
        }
        $ranges[] = [$start, $prev];

        $labels = array_map(function ($range) use ($order) {
            [$start, $end] = $range;
            $startLabel = self::WEEK_DAYS[$order[$start]]['uz'];

            return $start === $end
                ? $startLabel
                : $startLabel . '–' . self::WEEK_DAYS[$order[$end]]['uz'];
        }, $ranges);

        return implode(', ', $labels);
    }
}
