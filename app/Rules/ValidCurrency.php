<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Symfony\Component\Intl\Currencies;

class ValidCurrency implements ValidationRule
{
    /**
     * Run the validation rule.
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Currencies::exists(strtoupper(trim($value)))) {
            $fail('The :attribute must be a valid ISO 4217 currency code.');
        }
    }
}
