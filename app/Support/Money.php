<?php

namespace App\Support;

/**
 * Amounts are added in whole cents to avoid floating point errors.
 */
class Money
{
    public static function toCents(string|int|float|null $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    /**
     * Decimal string for the database.
     */
    public static function fromCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }

    /**
     * Price as shown to customers. Cents only appear when there are any.
     */
    public static function format(int $cents): string
    {
        return "$\u{00A0}".number_format($cents / 100, $cents % 100 === 0 ? 0 : 2, ',', '.');
    }
}
