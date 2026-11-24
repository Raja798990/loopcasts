<?php

namespace App\Support;

/**
 * The VAT rules from the handbook (chapter 1), in one place:
 * - Belgium: 21% (private and company)
 * - other EU country, private person (no VAT number): 21%
 * - other EU country, company with a VAT number: 0% and "VAT reverse charged" on the invoice
 * - outside the EU: 0%
 * All amounts in cents; rounding half up on the VAT amount.
 */
final class VatCalculator
{
    public const BELGIUM = 'belgium';

    public const EU_PRIVATE = 'eu_private';

    public const REVERSE_CHARGE = 'reverse_charge';

    public const OUTSIDE_EU = 'outside_eu';

    public const EU_COUNTRIES = [
        'AT', 'BE', 'BG', 'CY', 'CZ', 'DE', 'DK', 'EE', 'ES', 'FI', 'FR', 'GR', 'HR', 'HU',
        'IE', 'IT', 'LT', 'LU', 'LV', 'MT', 'NL', 'PL', 'PT', 'RO', 'SE', 'SI', 'SK',
    ];

    /**
     * @return array{rule: string, rate: int, vat_cents: int, total_cents: int, note: ?string}
     */
    public static function calculate(int $priceExclCents, string $country, ?string $vatNumber): array
    {
        $country = strtoupper(trim($country));
        $hasVatNumber = self::normalizeVatNumber($vatNumber) !== null;

        [$rule, $rate] = match (true) {
            $country === 'BE' => [self::BELGIUM, 21],
            in_array($country, self::EU_COUNTRIES, true) && $hasVatNumber => [self::REVERSE_CHARGE, 0],
            in_array($country, self::EU_COUNTRIES, true) => [self::EU_PRIVATE, 21],
            default => [self::OUTSIDE_EU, 0],
        };

        $vat = intdiv($priceExclCents * $rate + 50, 100);

        return [
            'rule' => $rule,
            'rate' => $rate,
            'vat_cents' => $vat,
            'total_cents' => $priceExclCents + $vat,
            'note' => $rule === self::REVERSE_CHARGE ? 'VAT reverse charged' : null,
        ];
    }

    /** "nl 8612.34.567 b01" → "NL861234567B01"; empty → null. */
    public static function normalizeVatNumber(?string $vatNumber): ?string
    {
        $clean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $vatNumber));

        return $clean === '' ? null : $clean;
    }

    /**
     * Basic format check: country prefix (Greece uses EL) followed by 2–13 letters/digits.
     * It does not ask the EU (VIES) whether the number really exists.
     */
    public static function vatNumberMatchesCountry(string $vatNumber, string $country): bool
    {
        $prefix = strtoupper($country) === 'GR' ? 'EL' : strtoupper($country);

        return (bool) preg_match('/^'.$prefix.'[0-9A-Z]{2,13}$/', $vatNumber);
    }
}
