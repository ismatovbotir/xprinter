<?php

namespace App\Models;

use App\Models\Concerns\TrackedByBuyer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ServiceRequest extends Model
{
    use Concerns\ByLocation, Concerns\HiddenInEmulation, LogsActivity, TrackedByBuyer;

    public const STATUSES = [
        'new' => 'Yangi',
        'received' => 'Qabul qilindi',
        'diagnosing' => 'Diagnostika',
        'waiting_parts' => 'Ehtiyot qism kutilmoqda',
        'repaired' => 'Tayyor',
        'returned' => 'Mijozga qaytarildi',
        'rejected' => 'Rad etildi',
    ];

    /** What the buyer asks for. Serial, receipt and purchase details matter only for a repair. */
    public const KINDS = [
        'repair' => "Ta'mir va kafolat",
        'setup' => "O'rnatish va sozlash",
        'maintenance' => 'Tozalash va profilaktika',
    ];

    public const CLOSED = ['returned', 'rejected'];

    public const WARRANTY = [
        'unknown' => 'Aniqlanmagan',
        'yes' => 'Kafolat bo\'yicha',
        'no' => 'Pullik',
    ];

    protected $fillable = [
        'code', 'kind', 'company_id', 'assigned_user_id', 'address_id', 'product_id', 'model_text', 'serial', 'serial_known',
        'region_id', 'name', 'phone', 'problem', 'purchase_date', 'bought_from_company_id',
        'bought_from_text', 'receipt_path', 'status', 'warranty', 'center_note', 'accepted_at', 'closed_at',
        'token', 'lang', 'telegram_chat_id', 'reply', 'replied_at',
    ];

    protected $attributes = ['kind' => 'repair'];

    protected $casts = [
        'serial_known' => 'boolean',
        'purchase_date' => 'date',
        'accepted_at' => 'datetime',
        'closed_at' => 'datetime',
        'replied_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $r) {
            $r->code ??= self::newCode();
        });
    }

    /** "S-7K4P2Q": short, no 0/O/1/I, easy to say on the phone. */
    public static function newCode(): string
    {
        do {
            $code = 'S-'.collect(range(1, 6))->map(fn () => '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'[random_int(0, 31)])->implode('');
        } while (self::where('code', $code)->exists());

        return $code;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('service')
            ->logOnly(['company_id', 'assigned_user_id', 'status', 'warranty'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function boughtFrom(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'bought_from_company_id');
    }

    public function modelLabel(): string
    {
        return $this->product?->model_number ?? ($this->model_text ?: '—');
    }

    public function number(): string
    {
        return $this->code;
    }

    public function subject(): string
    {
        return __("services.kinds.{$this->kind}").($this->modelLabel() === '—' ? '' : ' · '.$this->modelLabel());
    }

    public function buyerStatus(?string $lang = null): string
    {
        return __("track.service_stage.{$this->status}", [], $lang);
    }

    public function buyerHint(): string
    {
        return __("track.service_hint.{$this->status}");
    }

    public function isOpen(): bool
    {
        return $this->company_id === null;
    }

    /** Unclaimed requests in regions where this service center has an address. */
    public function scopeOpenForCompany(Builder $query, Company $company): Builder
    {
        $regionIds = $company->addresses()->join('cities', 'cities.id', '=', 'addresses.city_id')->pluck('cities.region_id');

        return $query->whereNull('company_id')->where('status', 'new')->whereIn('region_id', $regionIds);
    }

    public static function normalizeSerial(?string $serial): ?string
    {
        $s = Str::upper(preg_replace('/\s+/', '', (string) $serial));

        return $s === '' ? null : $s;
    }
}
