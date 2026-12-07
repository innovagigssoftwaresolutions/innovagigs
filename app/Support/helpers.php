<?php

use App\Support\NumberFormat;

if (! function_exists('formatNumber')) {
    /**
     * Global compact number helper for Blade stat cards.
     *
     * formatNumber(999) → "999"; formatNumber(1200) → "1.2K";
     * formatNumber(1250000) → "1.25M".
     * See App\Support\NumberFormat::short() for exact rules.
     *
     * Never use for money — keep currency fully formatted.
     */
    function formatNumber(int|float|string|null $number): string
    {
        return NumberFormat::short($number);
    }
}

if (! function_exists('formatCount')) {
    /**
     * Alias of formatNumber() for readability in Blade templates.
     */
    function formatCount(int|float|string|null $number): string
    {
        return NumberFormat::short($number);
    }
}
