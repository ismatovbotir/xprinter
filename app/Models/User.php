<?php

namespace App\Models;

use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * @property string      $id
 * @property string      $name
 * @property string      $email
 * @property string      $password
 * @property string      $role
 * @property string|null $company_id
 * @property string      $lang
 * @property string|null $telegram_chat_id
 * @property string|null $two_factor_secret
 * @property \Carbon\Carbon|null $two_factor_confirmed_at
 * @property array|null  $permissions
 */
class User extends Authenticatable implements HasLocalePreference
{
    use HasFactory, Notifiable, HasUuids, LogsActivity;

    /**
     * Capabilities an owner can grant to a `user` inside their company.
     * null permissions = legacy "all" so existing operators keep working.
     */
    public const PERMISSIONS = [
        'manage_prices'  => 'Narxlar va assortiment',
        'manage_serials' => 'Seriya raqamlari va sotuvlar',
        'view_leads'     => 'Lidlar (so\'rovlar)',
        'manage_service' => 'Servis so\'rovlari (ta\'mir)',
    ];

    protected $fillable = [
        'name', 'last_name', 'email', 'password', 'role', 'company_id', 'lang', 'phone', 'telegram_chat_id', 'daily_report',
        'permissions', 'address_id', 'two_factor_secret', 'two_factor_confirmed_at', 'ui_state',
    ];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret'];

    protected function casts(): array
    {
        return [
            'email_verified_at'       => 'datetime',
            'password'                => 'hashed',
            'two_factor_secret'       => 'encrypted',
            'two_factor_confirmed_at' => 'datetime',
            'permissions'             => 'array',
            'ui_state'                => 'array',
            'daily_report'            => 'boolean',
        ];
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('users')
            ->logOnly(['name', 'email', 'role', 'company_id', 'permissions', 'address_id', 'two_factor_confirmed_at'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    /** Notifications are sent in the user's own language. */
    public function preferredLocale(): string
    {
        return $this->lang ?: 'uz';
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function clientMessages(): HasMany
    {
        return $this->hasMany(ClientMessage::class);
    }

    public function isAdmin(): bool    { return $this->role === 'admin'; }
    public function isProducer(): bool { return $this->role === 'producer'; }
    public function isOwner(): bool    { return $this->role === 'owner'; }
    public function isUser(): bool     { return $this->role === 'user'; }
    public function isClient(): bool   { return $this->role === 'client'; }

    /** Roles that must never be linked to a company. */
    public function isCompanyForbidden(): bool
    {
        return in_array($this->role, ['admin', 'producer'], true);
    }

    /** Roles that can belong to a company. */
    public function canHaveCompany(): bool
    {
        return in_array($this->role, ['owner', 'user'], true);
    }

    // ── Location ─────────────────────────────────────────────

    /** The location an employee works for. Empty: all locations of the company. */
    public function address(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    /** Only employees are limited to a location; the owner always has all of them. */
    public function locationId(): ?int
    {
        return $this->isUser() ? $this->address_id : null;
    }

    public function locationRegionId(): ?int
    {
        return $this->locationId() ? $this->address?->city?->region_id : null;
    }

    /** A request of this location, or (not taken yet) of this region, is this person's business. */
    public function coversLocation(?int $addressId, ?int $regionId = null): bool
    {
        if (! $this->locationId()) {
            return true;
        }

        return $addressId ? $this->address_id === $addressId : ($regionId !== null && $this->locationRegionId() === $regionId);
    }

    // ── Company permissions ──────────────────────────────────

    /** Owners (and admins) can do everything; operators only what they were granted. */
    public function hasPermission(string $key): bool
    {
        if ($this->isAdmin() || $this->isOwner()) {
            return true;
        }

        if (!$this->isUser()) {
            return false;
        }

        // Legacy operators created before permissions existed keep full access.
        if ($this->permissions === null) {
            return true;
        }

        return in_array($key, $this->permissions, true);
    }

    /** After a password change: ends other sessions and "remember me" on every device. */
    /** Before deleting: records that must keep an author or a responsible person go to $to. */
    public function handOverTo(User $to): void
    {
        foreach (['addresses' => 'user_id', 'contacts' => 'user_id', 'rates' => 'user_id', 'leads' => 'assigned_user_id', 'service_requests' => 'assigned_user_id', 'part_requests' => 'user_id'] as $table => $column) {
            \Illuminate\Support\Facades\DB::table($table)->where($column, $this->id)->update([$column => $to->id]);
        }
    }

    public function signOutEverywhere(?string $exceptSession = null): void
    {
        $this->forceFill(['remember_token' => \Illuminate\Support\Str::random(60)])->saveQuietly();

        if (config('session.driver') === 'database') {
            \Illuminate\Support\Facades\DB::table(config('session.table', 'sessions'))->where('user_id', $this->id)
                ->when($exceptSession, fn ($q) => $q->where('id', '!=', $exceptSession))->delete();
        }
    }

    // ── Two-factor auth ──────────────────────────────────────

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    public function redirectPath(): string
    {
        return match($this->role) {
            'admin'    => '/admin',
            'producer' => '/producer',
            'owner'    => $this->ownerRedirect(),
            'user'     => $this->userRedirect(),
            default    => '/',
        };
    }

    /**
     * An owner must connect Telegram before anything else in the cabinet. Not asked when the site has no bot
     * (nobody could get in) and in the admin's sample cabinet.
     */
    public function mustConnectTelegram(): bool
    {
        return $this->isOwner() && ! $this->telegram_chat_id
            && ! \App\Support\Emulation::active()
            && app(\App\Services\TelegramBotService::class)->isAvailable();
    }

    private function ownerRedirect(): string
    {
        if ($this->mustConnectTelegram()) {
            return '/marketplace/telegram';
        }

        $company = $this->company;
        if (!$company) {
            return '/marketplace/onboarding';
        }
        return match($company->status) {
            'approved' => '/marketplace',
            default    => '/marketplace/pending',
        };
    }

    private function userRedirect(): string
    {
        $company = $this->company;
        if (!$company || $company->status !== 'approved') {
            return '/';
        }
        return '/marketplace';
    }
}
