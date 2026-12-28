<?php

namespace App\Models\Concerns;

use App\Support\Emulation;
use Illuminate\Database\Eloquent\Builder;

/** While an admin looks at a sample cabinet, real records of this model can't be read: only the sample ones exist. */
trait HiddenInEmulation
{
    protected static function bootHiddenInEmulation(): void
    {
        static::addGlobalScope('emulation', function (Builder $query) {
            if (Emulation::active() && static::hiddenInEmulation()) {
                $query->whereIn($query->qualifyColumn('id'), Emulation::ids($query->getModel()->getTable()));
            }
        });
    }

    protected static function hiddenInEmulation(): bool
    {
        return true;
    }
}
