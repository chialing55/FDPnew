<?php

namespace App\Support\Fushan;

final class SeedTrap
{
    public static function isSurveyTrap(mixed $value): bool
    {
        $value = self::normalize($value);

        return preg_match('/^\d{3}$/', $value) === 1
            && (int) $value >= 1 && (int) $value <= 107 && (int) $value !== 42;
    }

    public static function normalize(mixed $value): string
    {
        $value = trim((string) $value);

        return preg_match('/^\d+$/', $value)
            ? str_pad((string) (int) $value, 3, '0', STR_PAD_LEFT)
            : $value;
    }

    public static function validationValue(mixed $value): mixed
    {
        $value = trim((string) $value);

        return preg_match('/^\d+$/', $value) ? (int) $value : $value;
    }
}
