<?php

declare(strict_types=1);

namespace App\Core;

final class Validator
{
    public static function required(string $value): bool
    {
        return trim($value) !== '';
    }

    public static function phone(string $value): bool
    {
        $digits = preg_replace('/\D+/', '', $value) ?? '';
        return strlen($digits) >= 10 && strlen($digits) <= 12;
    }

    public static function pin4(string $value): bool
    {
        return (bool) preg_match('/^\d{4}$/', $value);
    }
}
