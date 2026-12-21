<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Polski NIP: 10 cyfr (myślniki i spacje są pomijane) z poprawną sumą kontrolną.
 */
class Nip implements ValidationRule
{
    private const WEIGHTS = [6, 5, 7, 2, 3, 4, 5, 6, 7];

    public static function normalize(?string $value): string
    {
        return preg_replace('/[\s-]/', '', (string) $value) ?? '';
    }

    public static function isValid(?string $value): bool
    {
        $nip = self::normalize($value);

        if (! preg_match('/^\d{10}$/', $nip)) {
            return false;
        }

        $sum = 0;
        foreach (self::WEIGHTS as $i => $weight) {
            $sum += (int) $nip[$i] * $weight;
        }

        $control = $sum % 11;

        return $control !== 10 && $control === (int) $nip[9];
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! self::isValid(is_string($value) ? $value : null)) {
            $fail('Podaj poprawny NIP (10 cyfr, np. 526-000-12-46).');
        }
    }
}
