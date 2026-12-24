<?php

namespace App\Support;

/**
 * Canonical country catalog for educator KYC, wallets, course pricing, and payouts.
 *
 * Single source of truth: no free-text country inputs anywhere in the app.
 */
class Countries
{
    /**
     * ISO 3166-1 alpha-2 country list with Bachs support metadata.
     *
     * @var array<string, array{name: string, bachs_supported: bool, currencies: array<int, string>, payout_note: string}>
     */
    private const CATALOG = [
        'NG' => [
            'name' => 'Nigeria',
            'bachs_supported' => true,
            'currencies' => ['NGN', 'USD'],
            'payout_note' => 'NGN and USD wallets supported. Withdraw to approved Nigerian bank accounts (NGN) or supported USD payout destinations.',
        ],
        'US' => [
            'name' => 'United States',
            'bachs_supported' => true,
            'currencies' => ['USD'],
            'payout_note' => 'USD wallet only. Withdraw to approved US bank accounts via supported USD payout routes.',
        ],
        'GB' => [
            'name' => 'United Kingdom',
            'bachs_supported' => true,
            'currencies' => ['USD'],
            'payout_note' => 'USD wallet only. Withdraw via Bachs-supported international USD payout routes.',
        ],
        'CA' => [
            'name' => 'Canada',
            'bachs_supported' => true,
            'currencies' => ['USD'],
            'payout_note' => 'USD wallet only. Withdraw via Bachs-supported international USD payout routes.',
        ],
        'GH' => [
            'name' => 'Ghana',
            'bachs_supported' => true,
            'currencies' => ['USD'],
            'payout_note' => 'USD wallet only. Withdraw via Bachs-supported payout routes for Ghana.',
        ],
        'KE' => [
            'name' => 'Kenya',
            'bachs_supported' => true,
            'currencies' => ['USD'],
            'payout_note' => 'USD wallet only. Withdraw via Bachs-supported payout routes for Kenya.',
        ],
        'ZA' => [
            'name' => 'South Africa',
            'bachs_supported' => true,
            'currencies' => ['USD'],
            'payout_note' => 'USD wallet only. Withdraw via Bachs-supported payout routes for South Africa.',
        ],
        'DE' => [
            'name' => 'Germany',
            'bachs_supported' => true,
            'currencies' => ['USD'],
            'payout_note' => 'USD wallet only. Withdraw via Bachs-supported international USD payout routes.',
        ],
        'FR' => [
            'name' => 'France',
            'bachs_supported' => true,
            'currencies' => ['USD'],
            'payout_note' => 'USD wallet only. Withdraw via Bachs-supported international USD payout routes.',
        ],
        'IE' => [
            'name' => 'Ireland',
            'bachs_supported' => true,
            'currencies' => ['USD'],
            'payout_note' => 'USD wallet only. Withdraw via Bachs-supported international USD payout routes.',
        ],
        'NL' => [
            'name' => 'Netherlands',
            'bachs_supported' => true,
            'currencies' => ['USD'],
            'payout_note' => 'USD wallet only. Withdraw via Bachs-supported international USD payout routes.',
        ],
        'AU' => [
            'name' => 'Australia',
            'bachs_supported' => true,
            'currencies' => ['USD'],
            'payout_note' => 'USD wallet only. Withdraw via Bachs-supported international USD payout routes.',
        ],
        'AE' => [
            'name' => 'United Arab Emirates',
            'bachs_supported' => true,
            'currencies' => ['USD'],
            'payout_note' => 'USD wallet only. Withdraw via Bachs-supported international USD payout routes.',
        ],
        'SG' => [
            'name' => 'Singapore',
            'bachs_supported' => true,
            'currencies' => ['USD'],
            'payout_note' => 'USD wallet only. Withdraw via Bachs-supported international USD payout routes.',
        ],
        'IN' => [
            'name' => 'India',
            'bachs_supported' => false,
            'currencies' => [],
            'payout_note' => 'Bachs connected-account onboarding and payouts are not currently enabled for this country.',
        ],
        'BR' => [
            'name' => 'Brazil',
            'bachs_supported' => false,
            'currencies' => [],
            'payout_note' => 'Bachs connected-account onboarding and payouts are not currently enabled for this country.',
        ],
        'MX' => [
            'name' => 'Mexico',
            'bachs_supported' => false,
            'currencies' => [],
            'payout_note' => 'Bachs connected-account onboarding and payouts are not currently enabled for this country.',
        ],
        'EG' => [
            'name' => 'Egypt',
            'bachs_supported' => false,
            'currencies' => [],
            'payout_note' => 'Bachs connected-account onboarding and payouts are not currently enabled for this country.',
        ],
        'PK' => [
            'name' => 'Pakistan',
            'bachs_supported' => false,
            'currencies' => [],
            'payout_note' => 'Bachs connected-account onboarding and payouts are not currently enabled for this country.',
        ],
        'PH' => [
            'name' => 'Philippines',
            'bachs_supported' => false,
            'currencies' => [],
            'payout_note' => 'Bachs connected-account onboarding and payouts are not currently enabled for this country.',
        ],
        'RW' => [
            'name' => 'Rwanda',
            'bachs_supported' => false,
            'currencies' => [],
            'payout_note' => 'Bachs connected-account onboarding and payouts are not currently enabled for this country.',
        ],
        'UG' => [
            'name' => 'Uganda',
            'bachs_supported' => false,
            'currencies' => [],
            'payout_note' => 'Bachs connected-account onboarding and payouts are not currently enabled for this country.',
        ],
        'TZ' => [
            'name' => 'Tanzania',
            'bachs_supported' => false,
            'currencies' => [],
            'payout_note' => 'Bachs connected-account onboarding and payouts are not currently enabled for this country.',
        ],
        'CM' => [
            'name' => 'Cameroon',
            'bachs_supported' => false,
            'currencies' => [],
            'payout_note' => 'Bachs connected-account onboarding and payouts are not currently enabled for this country.',
        ],
        'SN' => [
            'name' => 'Senegal',
            'bachs_supported' => false,
            'currencies' => [],
            'payout_note' => 'Bachs connected-account onboarding and payouts are not currently enabled for this country.',
        ],
        'ES' => [
            'name' => 'Spain',
            'bachs_supported' => false,
            'currencies' => [],
            'payout_note' => 'Bachs connected-account onboarding and payouts are not currently enabled for this country.',
        ],
        'IT' => [
            'name' => 'Italy',
            'bachs_supported' => false,
            'currencies' => [],
            'payout_note' => 'Bachs connected-account onboarding and payouts are not currently enabled for this country.',
        ],
        'JP' => [
            'name' => 'Japan',
            'bachs_supported' => false,
            'currencies' => [],
            'payout_note' => 'Bachs connected-account onboarding and payouts are not currently enabled for this country.',
        ],
    ];

    /**
     * @return array<string, array{code: string, name: string, bachs_supported: bool, currencies: array<int, string>, payout_note: string}>
     */
    public static function all(): array
    {
        $configured = config('bachs.connect.supported_countries');
        $supportedList = is_array($configured)
            ? array_map('strtoupper', $configured)
            : null;

        $result = [];
        foreach (self::CATALOG as $code => $entry) {
            $supported = $supportedList !== null
                ? in_array($code, $supportedList, true)
                : $entry['bachs_supported'];

            $currencies = $supported
                ? ($code === 'NG' ? ['NGN', 'USD'] : ['USD'])
                : [];

            $result[$code] = [
                'code' => $code,
                'name' => $entry['name'],
                'bachs_supported' => $supported,
                'currencies' => $currencies,
                'payout_note' => $supported
                    ? $entry['payout_note']
                    : 'Bachs connected-account onboarding and payouts are not currently supported for this country. You can still create and sell courses, or contact support for payout availability.',
            ];
        }

        uasort($result, fn (array $a, array $b) => strcmp($a['name'], $b['name']));

        return $result;
    }

    /**
     * @return array<string, array{code: string, name: string, bachs_supported: bool, currencies: array<int, string>, payout_note: string}>
     */
    public static function search(string $query): array
    {
        $q = strtolower(trim($query));
        $all = self::all();

        if ($q === '') {
            return $all;
        }

        return array_filter($all, function (array $entry) use ($q) {
            return str_contains(strtolower($entry['name']), $q)
                || str_contains(strtolower($entry['code']), $q);
        });
    }

    /**
     * @return array{code: string, name: string, bachs_supported: bool, currencies: array<int, string>, payout_note: string}|null
     */
    public static function find(?string $code): ?array
    {
        if (! is_string($code)) {
            return null;
        }

        $code = strtoupper(trim($code));

        return self::all()[$code] ?? null;
    }

    public static function isValid(?string $code): bool
    {
        return self::find($code) !== null;
    }

    public static function isBachsSupported(?string $code): bool
    {
        $entry = self::find($code);

        return (bool) ($entry['bachs_supported'] ?? false);
    }

    /**
     * @return array<int, string>
     */
    public static function allowedCurrencies(?string $code): array
    {
        $entry = self::find($code);

        return $entry['currencies'] ?? [];
    }

    public static function name(?string $code): string
    {
        $entry = self::find($code);

        return $entry['name'] ?? strtoupper((string) $code);
    }
}
