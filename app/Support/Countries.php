<?php

namespace App\Support;

/** Country dropdown for the order form: ISO codes, Belgium first, then the EU, then the rest. */
final class Countries
{
    private const NAMES = [
        'BE' => 'Belgium',
        'AT' => 'Austria', 'BG' => 'Bulgaria', 'HR' => 'Croatia', 'CY' => 'Cyprus', 'CZ' => 'Czechia',
        'DK' => 'Denmark', 'EE' => 'Estonia', 'FI' => 'Finland', 'FR' => 'France', 'DE' => 'Germany',
        'GR' => 'Greece', 'HU' => 'Hungary', 'IE' => 'Ireland', 'IT' => 'Italy', 'LV' => 'Latvia',
        'LT' => 'Lithuania', 'LU' => 'Luxembourg', 'MT' => 'Malta', 'NL' => 'Netherlands', 'PL' => 'Poland',
        'PT' => 'Portugal', 'RO' => 'Romania', 'SK' => 'Slovakia', 'SI' => 'Slovenia', 'ES' => 'Spain', 'SE' => 'Sweden',
        'AU' => 'Australia', 'CA' => 'Canada', 'IN' => 'India', 'JP' => 'Japan', 'MA' => 'Morocco', 'NO' => 'Norway',
        'CH' => 'Switzerland', 'TR' => 'Turkey', 'GB' => 'United Kingdom', 'US' => 'United States',
    ];

    /** @return array<string, string> */
    public static function all(): array
    {
        return self::NAMES;
    }

    public static function name(string $code): string
    {
        return self::NAMES[$code] ?? $code;
    }
}
