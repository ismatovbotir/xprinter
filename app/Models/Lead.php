<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Lead extends Model
{
    use LogsActivity;

    public const STATUSES = [
        'new' => 'Yangi',
        'in_progress' => 'Ishlanmoqda',
        'won' => 'Sotildi',
        'lost' => "Bo'lmadi",
        'spam' => 'Spam',
    ];

    public const SOURCES = [
        'product_page' => 'Mahsulot sahifasi',
        'partner_page' => 'Diler sahifasi',
        'region_form' => "Viloyat bo'yicha so'rov",
        'telegram' => 'Telegram',
        'chatbot' => 'Chat',
    ];

    protected $fillable = [
        'company_id', 'product_id', 'region_id', 'assigned_user_id', 'type', 'source',
        'name', 'phone', 'message', 'status', 'accepted_at', 'closed_at',
    ];

    protected $casts = [
        'accepted_at' => 'datetime',
        'closed_at' => 'datetime',
        'unclaimed_notified_at' => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('leads')
            ->logOnly(['company_id', 'assigned_user_id', 'status'])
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

    /** Region requests nobody has accepted yet, in this company's regions. None after its subscription ends. */
    public function scopeOpenForCompany(Builder $query, Company $company): Builder
    {
        $regionIds = $company->subscriptionActive() ? $company->regionIds() : [];

        return $query->where('type', 'region')->whereNull('company_id')->where('status', 'new')
            ->whereIn('region_id', $regionIds);
    }

    public function isOpenRegionRequest(): bool
    {
        return $this->type === 'region' && $this->company_id === null;
    }
}
