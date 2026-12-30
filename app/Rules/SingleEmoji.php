<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Jeden viditeľný znak, ktorý je symbol — nie písmeno, číslica ani text.
 *
 * Zoznam na výber má klient. Server ho nepozná zámerne — nové emoji sa tak dá
 * pridať aj bez nasadenia.
 */
class SingleEmoji implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $value = is_string($value) ? $value : '';

        $ok = grapheme_strlen($value) === 1
            && preg_match('/\p{So}/u', $value) === 1
            && preg_match('/[\p{L}\p{N}\p{P}\p{Z}]/u', $value) === 0;

        if (! $ok) {
            $fail('Reakcia musí byť jedno emoji.');
        }
    }
}
