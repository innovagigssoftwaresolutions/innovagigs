<?php

namespace App\Support;

/**
 * Global compact number formatter for dashboard / stat cards.
 *
 * Keeps cards compact when production data grows large:
 *   0 → 0, 999 → 999, 1000 → 1K, 1200 → 1.2K,
 *   25400 → 25.4K, 1000000 → 1M, 1250000 → 1.25M, 1500000000 → 1.5B
 *
 * Financial amounts must NOT use this — keep full currency precision
 * (e.g. ₦125,450.00) wherever money is displayed.
 */
class NumberFormat
{
    /**
     * Abbreviate large counts for stat cards.
     *
     * @param  int|float|string|null  $number
     */
    public static function short(int|float|string|null $number): string
    {
        if ($number === null || $number === '') {
            return '0';
        }

        if (! is_numeric($number)) {
            return '0';
        }

        $n = (float) $number;

        if ($n < 0) {
            return '0';
        }

        if ($n < 1000) {
            // Preserve small numbers exactly (avoid 999 → 0.9K etc).
            // Keep integers clean; trim meaningless decimals.
            if (floor($n) == $n) {
                return (string) (int) $n;
            }

            return rtrim(rtrim(number_format($n, 1, '.', ''), '0'), '.');
        }

        $divisor = 1;
        $suffix = '';

        if ($n >= 1_000_000_000_000) {
            $divisor = 1_000_000_000_000;
            $suffix = 'T';
        } elseif ($n >= 1_000_000_000) {
            $divisor = 1_000_000_000;
            $suffix = 'B';
        } elseif ($n >= 1_000_000) {
            $divisor = 1_000_000;
            $suffix = 'M';
        } else {
            $divisor = 1_000;
            $suffix = 'K';
        }

        $scaled = $n / $divisor;

        // Consistent readable precision:
        //   < 10  → up to 2 decimals (1.25M, 1.5K)
        //   < 100 → up to 1 decimal  (25.4K, 10.5M)
        //   else  → whole numbers    (100K, 250M)
        if ($scaled >= 100) {
            $rounded = (string) round($scaled);
        } elseif ($scaled >= 10) {
            $rounded = rtrim(rtrim(number_format($scaled, 1, '.', ''), '0'), '.');
        } else {
            $rounded = rtrim(rtrim(number_format($scaled, 2, '.', ''), '0'), '.');
        }

        return $rounded.$suffix;
    }

    /**
     * Full thousands-separated count for tooltips / title attributes.
     */
    public static function full(int|float|string|null $number): string
    {
        if ($number === null || $number === '' || ! is_numeric($number)) {
            return '0';
        }

        return number_format((float) $number, 0, '.', ',');
    }
}
