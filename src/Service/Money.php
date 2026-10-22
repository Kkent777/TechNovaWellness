<?php
declare(strict_types=1);

namespace App\Service;

use InvalidArgumentException;

/** Exact non-negative decimal(10,2) money conversions. */
final class Money
{
    public const MAX_CENTS = 9999999999;

    /** Convert a decimal string without floating-point arithmetic. */
    public static function toCents(string $amount): int
    {
        if (!preg_match('/^(\d+)(?:\.(\d{1,2}))?$/D', $amount, $matches)) {
            throw new InvalidArgumentException('Invalid monetary amount.');
        }
        $whole = ltrim($matches[1], '0');
        if (strlen($whole) > 8) {
            throw new InvalidArgumentException('Monetary amount exceeds the supported maximum.');
        }

        return (int)$whole * 100 + (int)str_pad($matches[2] ?? '', 2, '0');
    }

    /** Format cents within the database monetary range. */
    public static function toDecimal(int $cents): string
    {
        if ($cents < 0 || $cents > self::MAX_CENTS) {
            throw new InvalidArgumentException('Monetary amount exceeds the supported range.');
        }

        return intdiv($cents, 100) . '.' . str_pad((string)($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
