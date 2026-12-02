<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class MaxWords implements ValidationRule
{
    private const MAX_WORDS = 255;

    /**
     * Run the validation rule.
     *
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $wordCount = preg_match_all('/[\p{L}\p{N}]+(?:[\'\x{2019}][\p{L}\p{N}]+)*/u', $value);

        if ($wordCount === false) {
            $fail("The {$attribute} must be valid text.");

            return;
        }

        if ($wordCount > self::MAX_WORDS) {
            $fail("The {$attribute} must not exceed ".self::MAX_WORDS.' words.');
        }
    }
}
