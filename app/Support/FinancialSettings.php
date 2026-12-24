<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Single source of truth for primary-admin configurable financial rules
 * persisted in `financial_settings`.
 */
class FinancialSettings
{
    public const DEFAULT_COMMISSION_PERCENTAGE = '20.0000';
    public const DEFAULT_MIN_WITHDRAWAL_NGN = '100.00';
    public const DEFAULT_MIN_WITHDRAWAL_USD = '100.00';
    public const DEFAULT_NEW_EDUCATOR_HOLD_DAYS = 0;
    public const DEFAULT_DESTINATION_COOLING_HOURS = 48;
    public const DEFAULT_STRICT_BANK_NAME_MATCH = true;

    public static function get(string $key, ?string $default = null): ?string
    {
        $value = DB::table('financial_settings')->where('key', $key)->value('value');

        return $value !== null ? (string) $value : $default;
    }

    public static function set(string $key, string $value): void
    {
        DB::table('financial_settings')->updateOrInsert(
            ['key' => $key],
            ['value' => $value, 'updated_at' => now()]
        );
    }

    /** Crescias platform commission percentage (0.0000 - 100.0000). */
    public static function commissionPercentage(): string
    {
        $value = self::get('commission_percentage');

        if ($value !== null && is_numeric($value) && (float) $value >= 0 && (float) $value <= 100) {
            return number_format((float) $value, 4, '.', '');
        }

        return self::DEFAULT_COMMISSION_PERCENTAGE;
    }

    /** Educator net share percentage (100 - commissionPercentage). */
    public static function educatorSharePercentage(): string
    {
        return bcsub('100.00', bcadd(self::commissionPercentage(), '0', 2), 2);
    }

    public static function minWithdrawal(string $currency): string
    {
        $currency = strtolower(trim($currency));
        $key = 'min_withdrawal_'.$currency;
        $default = $currency === 'usd' ? self::DEFAULT_MIN_WITHDRAWAL_USD : self::DEFAULT_MIN_WITHDRAWAL_NGN;
        $value = self::get($key);

        if ($value !== null && is_numeric($value) && bccomp($value, '0', 2) > 0) {
            return bcadd($value, '0', 2);
        }

        return $default;
    }

    /** Returns null when no maximum limit is configured (0 or unset). */
    public static function maxWithdrawal(string $currency): ?string
    {
        $currency = strtolower(trim($currency));
        $value = self::get('max_withdrawal_'.$currency);

        if ($value !== null && is_numeric($value) && bccomp($value, '0', 2) > 0) {
            return bcadd($value, '0', 2);
        }

        return null;
    }

    public static function newEducatorHoldDays(): int
    {
        $value = self::get('new_educator_hold_days');

        if ($value !== null && is_numeric($value)) {
            return max(0, min(90, (int) $value));
        }

        return self::DEFAULT_NEW_EDUCATOR_HOLD_DAYS;
    }

    public static function destinationCoolingHours(): int
    {
        $value = self::get('destination_cooling_hours');

        if ($value !== null && is_numeric($value)) {
            return max(0, min(168, (int) $value));
        }

        return self::DEFAULT_DESTINATION_COOLING_HOURS;
    }

    public static function strictBankNameMatch(): bool
    {
        $value = self::get('strict_bank_name_match');
        if ($value === null) {
            return self::DEFAULT_STRICT_BANK_NAME_MATCH;
        }

        return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
    }

    /**
     * Normalized name-token comparison to block third-party/mule bank accounts.
     * Matches if at least 2 significant tokens overlap, or all tokens of the shorter name match.
     */
    public static function bankHolderNameMatches(string $educatorName, string $accountHolderName): bool
    {
        $normalize = static function (string $name): array {
            $clean = strtolower(preg_replace('/[^a-zA-Z\s]/', ' ', $name) ?? '');
            $parts = preg_split('/\s+/', trim($clean)) ?: [];

            return array_values(array_unique(array_filter($parts, fn (string $p) => strlen($p) >= 2)));
        };

        $a = $normalize($educatorName);
        $b = $normalize($accountHolderName);

        if (empty($a) || empty($b)) {
            return false;
        }

        $overlap = count(array_intersect($a, $b));
        $needed = min(2, min(count($a), count($b)));

        return $overlap >= $needed;
    }

    /** @return array<string, mixed> */
    public static function snapshot(): array
    {
        return [
            'commission_percentage' => bcadd(self::commissionPercentage(), '0', 2),
            'educator_share_percentage' => self::educatorSharePercentage(),
            'min_withdrawal_ngn' => self::minWithdrawal('NGN'),
            'max_withdrawal_ngn' => self::maxWithdrawal('NGN'),
            'min_withdrawal_usd' => self::minWithdrawal('USD'),
            'max_withdrawal_usd' => self::maxWithdrawal('USD'),
            'new_educator_hold_days' => self::newEducatorHoldDays(),
            'destination_cooling_hours' => self::destinationCoolingHours(),
            'strict_bank_name_match' => self::strictBankNameMatch(),
        ];
    }
}
