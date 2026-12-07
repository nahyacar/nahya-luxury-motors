<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class IsraeliPhone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! is_valid_israeli_phone($value)) {
            $fail(__('ui.validation.israeli_phone'));
        }
    }
}
