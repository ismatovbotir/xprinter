<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property string $id
 * @property string $name
 * @property string|null $brand
 * @property string $inn
 * @property string|null $phone
 * @property string|null $legal_form
 * @property string|null $logo
 * @property string|null $slug
 * @property array $types
 * @property string $status
 * @property string $vat_status
 * @property string $manufacturer_status
 */
class Company extends Model
{
    use Concerns\HiddenInEmulation, HasUuids, LogsActivity;

    protected $fillable = [
        'name', 'brand', 'inn', 'phone', 'legal_form', 'logo', 'slug',
        'types', 'service_requested_at', 'status', 'vat_status', 'vat_claimed', 'vat_requested_at', 'registry_data', 'manufacturer_status', 'admin_note',
        'trial_started_at', 'paid_until',
    ];

    protected $casts = [
        'types'            => 'array',
        'registry_data'    => 'array',
        'service_requested_at' => 'datetime',
        'vat_requested_at' => 'datetime',
        'trial_started_at' => 'datetime',
        'paid_until'       => 'date',
    ];

    /** Sellers are public on the site; only the producer panel lists and counts them. */
    protected static function hiddenInEmulation(): bool
    {
        return request()->routeIs('producer.*');
    }

    protected static function booted(): void
    {
        // Showcase prices include VAT for VAT payers.
        static::updated(function (self $company): void {
            if ($company->wasChanged('vat_status')) {
                \App\Services\Pricing::refreshShowcase(CompanyProduct::where('company_id', $company->id));
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('companies')
            ->logOnly(['name', 'brand', 'inn', 'status', 'vat_status', 'manufacturer_status', 'types', 'admin_note', 'trial_started_at', 'paid_until'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /** Own USD rate and rounding rule; when expired it stays in use until updated. */
    public function rate(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(Rate::class);
    }

    public function agreements(): HasMany
    {
        return $this->hasMany(CompanyAgreement::class);
    }

    /** True when a published terms version exists that this company has not accepted yet. */
    public function needsTermsAcceptance(): bool
    {
        $current = PartnerTerm::current();

        return $current && ! $this->agreements()->where('partner_term_id', $current->id)->exists();
    }

    /** Record acceptance of the given version (idempotent). */
    public function acceptTerms(PartnerTerm $term, ?User $user, ?\Illuminate\Http\Request $request = null): CompanyAgreement
    {
        return $this->agreements()->firstOrCreate(
            ['partner_term_id' => $term->id],
            [
                'user_id' => $user?->id,
                'accepted_at' => now(),
                'ip' => $request?->ip(),
                'user_agent' => $request ? mb_substr((string) $request->userAgent(), 0, 500) : null,
            ],
        );
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    /** Regions where the company has a location. */
    /** The location a request belongs to when there is no choice: the only one (in the region, if given). */
    public function onlyLocationId(?int $regionId = null): ?int
    {
        $ids = $this->addresses()
            ->when($regionId, fn ($q) => $q->whereHas('city', fn ($c) => $c->where('region_id', $regionId)))
            ->limit(2)->pluck('id');

        return $ids->count() === 1 ? $ids[0] : null;
    }

    public function regionIds(): \Illuminate\Support\Collection
    {
        return $this->addresses()->join('cities', 'cities.id', '=', 'addresses.city_id')->pluck('cities.region_id')->unique()->values();
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    public function companyProducts(): HasMany
    {
        return $this->hasMany(CompanyProduct::class);
    }

    /** Offers repair and warranty service (business type "service"). */
    public function isServiceCenter(): bool
    {
        return in_array('service', $this->types ?? [], true);
    }

    /** Permissions an owner can give: serial sales are not in use yet, repairs are only for service centers. */
    public function grantablePermissions(): array
    {
        return array_values(array_diff(
            array_keys(User::PERMISSIONS),
            ['manage_serials'],
            $this->isServiceCenter() ? [] : ['manage_service'],
        ));
    }

    /** Waiting for admin review of the "service" type. */
    public function hasPendingServiceRequest(): bool
    {
        return $this->service_requested_at !== null && ! $this->isServiceCenter();
    }

    /** The owner says "VAT payer" and waits for an admin to confirm. */
    public function hasPendingVatRequest(): bool
    {
        return $this->vat_requested_at !== null && $this->vat_status !== 'payer';
    }

    public function scopeVatRequested($query)
    {
        return $query->whereNotNull('vat_requested_at')->where('vat_status', '!=', 'payer');
    }

    public function scopeServiceRequested($query)
    {
        return $query->whereNotNull('service_requested_at')
            ->where(fn ($q) => $q->whereNull('types')->orWhereJsonDoesntContain('types', 'service'));
    }

    /** Opens the platform to the company and tells its owners. */
    public function approve(?string $note = null): void
    {
        $this->update(['status' => 'approved', 'admin_note' => $note]);
        \Illuminate\Support\Facades\Notification::send(
            $this->users()->where('role', 'owner')->get(),
            new \App\Notifications\CompanyStatusChanged($this, 'approved'),
        );
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    // ── Subscription ─────────────────────────────────────────────
    // Trial starts with the first product in the assortment; then monthly fee (config/subscription.php).

    /** Payments that count; ones cancelled as a mistake are only on the admin billing page. */
    public function subscriptionPayments(): HasMany
    {
        return $this->hasMany(SubscriptionPayment::class)->whereNull('cancelled_at')->latest('period_to');
    }

    /** Xprinter certificates, given by the super admin. */
    public function certificates(): HasMany
    {
        return $this->hasMany(CompanyCertificate::class)->latest('id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->latest('id');
    }

    public function trialEndsAt(): ?\Carbon\CarbonInterface
    {
        return $this->trial_started_at?->copy()->addDays(config('subscription.trial_days'))->endOfDay();
    }

    /** Last moment offers stay public: the later of trial end and paid period. Null = not started. */
    public function activeUntil(): ?\Carbon\CarbonInterface
    {
        if (!$this->trial_started_at) {
            return null;
        }

        $paid = $this->paid_until?->copy()->endOfDay();

        return $paid && $paid->greaterThan($this->trialEndsAt()) ? $paid : $this->trialEndsAt();
    }

    /** not_started | trial | active | expired */
    public function subscriptionStatus(): string
    {
        if (!$this->trial_started_at) {
            return 'not_started';
        }
        if ($this->activeUntil()->isPast()) {
            return 'expired';
        }

        return $this->paid_until && $this->paid_until->copy()->endOfDay()->greaterThanOrEqualTo(now()) ? 'active' : 'trial';
    }

    public function subscriptionActive(): bool
    {
        return $this->subscriptionStatus() !== 'expired';
    }

    public function daysLeft(): ?int
    {
        $until = $this->activeUntil();

        // Calendar days: started today with a 30-day trial = 30 left; 0 = ends today.
        return $until ? max(0, (int) today()->diffInDays($until->copy()->startOfDay(), false)) : null;
    }

    /** Called when the first product is added: starts the free trial once. */
    public function startTrial(): void
    {
        if (!$this->trial_started_at) {
            $this->forceFill(['trial_started_at' => now()])->save();
        }
    }

    /** Extends the paid period by N months from the later of today / current end. */
    public function recordPayment(int $months, int $amount, ?User $by = null, ?string $note = null): SubscriptionPayment
    {
        $from = $this->activeUntil() && $this->activeUntil()->isFuture()
            ? $this->activeUntil()->copy()->addDay()->startOfDay()
            : now()->startOfDay();
        $to = $from->copy()->addMonthsNoOverflow($months)->subDay();

        $this->startTrial();
        $this->forceFill(['paid_until' => $to->toDateString()])->save();

        return $this->subscriptionPayments()->create([
            'recorded_by' => $by?->id,
            'months'      => $months,
            'amount'      => $amount,
            'period_from' => $from->toDateString(),
            'period_to'   => $to->toDateString(),
            'note'        => $note,
        ]);
    }

    /** Approved companies whose offers may be shown publicly (subscription not expired). */
    public function scopeListed($query)
    {
        return $query->where('status', 'approved')->where(fn ($q) => self::whereSubscriptionActive($q));
    }

    /** Subscription condition usable on any query that has the companies table (optionally aliased). */
    public static function whereSubscriptionActive($query, string $table = 'companies')
    {
        return $query->whereNull("{$table}.trial_started_at")
            ->orWhere("{$table}.trial_started_at", '>=', now()->subDays(config('subscription.trial_days'))->startOfDay())
            ->orWhere("{$table}.paid_until", '>=', now()->toDateString());
    }

    public function isAuthorized(): bool
    {
        return \in_array($this->manufacturer_status, ['authorized_partner', 'authorized_distributor'], true);
    }

    /** Public-facing name: the brand the dealer chose, falling back to the legal name. */
    public function logoUrl(): ?string
    {
        return $this->logo ? \Illuminate\Support\Facades\Storage::disk('public')->url($this->logo) : null;
    }

    public function displayName(): string
    {
        return $this->brand ?: $this->name;
    }

    /** "Samarqand viloyati, Urgut": region first, in alphabetical order, current locale. */
    public function places(): array
    {
        $name = fn ($model) => ($model?->translations->firstWhere('lang', app()->getLocale()) ?? $model?->translations->first())?->name;

        return $this->addresses
            ->map(fn (Address $a) => implode(', ', array_unique(array_filter([$name($a->city?->region), $name($a->city)]))))
            ->filter()->unique()->sort()->values()->all();
    }

    /** "Toshkent, Toshkent shahri" style labels of the company's cities, current locale. */
    public function cityLabels(): array
    {
        $lang = app()->getLocale();

        return $this->addresses
            ->map(function (Address $a) use ($lang) {
                $city   = $a->city?->translations->firstWhere('lang', $lang)?->name ?? $a->city?->translations->first()?->name;
                $region = $a->city?->region?->translations->firstWhere('lang', $lang)?->name;

                return $city ? ($region && $region !== $city ? "{$city}, {$region}" : $city) : null;
            })
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function serials(): HasMany
    {
        return $this->hasMany(ProductSerial::class);
    }
}
