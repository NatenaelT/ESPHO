<?php

namespace App\Support;

use InvalidArgumentException;

final class Money
{
    public static function format(?int $minor, string $currency = 'ETB'): string
    {
        return $currency.' '.number_format(($minor ?? 0) / 100, 2);
    }

    /** Parse a user-entered major-unit amount ("1,500.50") into integer minor units without floats. */
    public static function toMinor(string|int|float $amount): int
    {
        $s = str_replace([',', ' '], '', (string) $amount);
        if (! preg_match('/^\d+(\.\d{1,2})?$/', $s)) {
            throw new InvalidArgumentException('Invalid amount.');
        }
        [$whole, $frac] = array_pad(explode('.', $s), 2, '0');

        return (int) $whole * 100 + (int) str_pad($frac, 2, '0');
    }

    public static function toMajorString(int $minor): string
    {
        return intdiv($minor, 100).'.'.str_pad((string) ($minor % 100), 2, '0', STR_PAD_LEFT);
    }
}
