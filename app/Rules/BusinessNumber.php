<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * An Israeli business number (ע.מ / ח.פ) is 9 digits with the same
 * check-digit algorithm as an Israeli ID.
 */
class BusinessNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) && ! is_int($value)) {
            $fail(__('ui.validation.business_number'));

            return;
        }

        if (! is_valid_israeli_id((string) $value)) {
            $fail(__('ui.validation.business_number'));
        }
    }
}
