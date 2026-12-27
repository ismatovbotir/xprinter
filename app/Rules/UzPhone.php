<?php

namespace App\Rules;

use App\Services\Leads;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** An Uzbek number in any common spelling; store it with Leads::normalizePhone(). */
class UzPhone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || Leads::normalizePhone($value) === null) {
            $fail(__('cabinet.phone_invalid'));
        }
    }
}
