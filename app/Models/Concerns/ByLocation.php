<?php

namespace App\Models\Concerns;

use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Buyer requests of a company belong to one of its locations. The owner and employees without a location
 * see all of them; an employee of a location sees its requests and the ones given to them personally.
 * Needs company_id, address_id, assigned_user_id, region_id and scopeOpenForCompany().
 */
trait ByLocation
{
    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    /** The company's own requests this person may see. */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $query->where($this->qualifyColumn('company_id'), $user->company_id);

        return ($location = $user->locationId())
            ? $query->where(fn (Builder $q) => $q->where('address_id', $location)->orWhere('assigned_user_id', $user->id))
            : $query;
    }

    /** Requests nobody has taken yet that this person may take. */
    public function scopeOpenFor(Builder $query, User $user): Builder
    {
        $query->openForCompany($user->company);

        return $user->locationId() ? $query->where('region_id', $user->locationRegionId()) : $query;
    }

    /** Gets the messages about this request. */
    public function reaches(User $user): bool
    {
        return $user->coversLocation($this->address_id, $this->company_id ? null : $this->region_id);
    }
}
