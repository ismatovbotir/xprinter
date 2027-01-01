<?php

namespace App\Models;

use App\Models\Concerns\TrackedByBuyer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Lead extends Model
{
    use Concerns\ByLocation, Concerns\HiddenInEmulation, LogsActivity, TrackedByBuyer;

    /** Without a reaction for this long, the buyer may send the request to other dealers. */
    public const PASS_ON_HOURS = 24;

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
        'company_id', 'product_id', 'version', 'region_id', 'address_id', 'assigned_user_id', 'type', 'source',
        'name', 'phone', 'message', 'status', 'accepted_at', 'closed_at',
        'token', 'lang', 'telegram_chat_id', 'reply', 'replied_at',
    ];

    protected $casts = [
        'accepted_at' => 'datetime',
        'closed_at' => 'datetime',
        'unclaimed_notified_at' => 'datetime',
        'replied_at' => 'datetime',
        'reminded_at' => 'datetime',
        'nudged_at' => 'datetime',
        'passed_on_at' => 'datetime',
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

    /** Sent to one dealer who has not reacted at all. */
    public function scopeUnanswered(Builder $query): Builder
    {
        return $query->where('type', 'dealer')->whereNotNull('company_id')->where('status', 'new')->whereNull('accepted_at');
    }

    /** The chosen dealer refused, or has been silent for a day. */
    public function canPassOn(): bool
    {
        return $this->token !== null && $this->type === 'dealer' && ($this->status === 'lost'
            || ($this->status === 'new' && ! $this->accepted_at && $this->created_at->lte(now()->subHours(self::PASS_ON_HOURS))));
    }

    public function number(): string
    {
        return '№ '.$this->id;
    }

    /** "XP-T80A · USB + LAN" */
    public function model(): ?string
    {
        return $this->product ? implode(' · ', array_filter([$this->product->model_number, $this->version])) : null;
    }

    public function subject(): string
    {
        return $this->model() ?? __('track.purchase');
    }

    /** sent / searching / accepted / answered / bought / closed: what the buyer sees instead of the dealer's own status. */
    public function buyerStage(): string
    {
        return match (true) {
            $this->status === 'won' => 'bought',
            in_array($this->status, ['lost', 'spam'], true) => 'closed',
            $this->isOpenRegionRequest() => 'searching',
            $this->reply !== null => 'answered',
            $this->status === 'in_progress' => 'accepted',
            default => 'sent',
        };
    }

    /** The words for sent / accepted / answered differ when there is no dealer. */
    private function stageGroup(string $group): string
    {
        return $this->isForPlatform() && in_array($this->buyerStage(), ['sent', 'accepted', 'answered'], true)
            ? "track.platform_{$group}." : "track.{$group}.";
    }

    public function buyerStatus(): string
    {
        return __($this->stageGroup('stage').$this->buyerStage());
    }

    public function buyerHint(): string
    {
        return __($this->stageGroup('hint').$this->buyerStage());
    }

    /** About a model nobody sells: the super admin answers instead of a dealer. */
    public function isForPlatform(): bool
    {
        return $this->type === 'platform';
    }

    /** Who answers the buyer. */
    public function answerer(): ?string
    {
        return $this->isForPlatform() ? 'Xprinter.uz' : $this->company?->displayName();
    }

    public function isOpenRegionRequest(): bool
    {
        return $this->type === 'region' && $this->company_id === null;
    }
}
