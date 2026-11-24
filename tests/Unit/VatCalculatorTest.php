<?php

namespace Tests\Unit;

use App\Support\VatCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class VatCalculatorTest extends TestCase
{
    #[DataProvider('cases')]
    public function test_the_four_vat_rules(string $country, ?string $vatNumber, string $rule, int $rate, int $vat, int $total): void
    {
        $result = VatCalculator::calculate(14900, $country, $vatNumber);

        $this->assertSame($rule, $result['rule']);
        $this->assertSame($rate, $result['rate']);
        $this->assertSame($vat, $result['vat_cents']);
        $this->assertSame($total, $result['total_cents']);
    }

    public static function cases(): array
    {
        return [
            'Belgian private person' => ['BE', null, VatCalculator::BELGIUM, 21, 3129, 18029],
            'Belgian company with VAT number still pays 21%' => ['BE', 'BE0123456789', VatCalculator::BELGIUM, 21, 3129, 18029],
            'French private person' => ['FR', null, VatCalculator::EU_PRIVATE, 21, 3129, 18029],
            'German company with VAT number' => ['DE', 'DE123456789', VatCalculator::REVERSE_CHARGE, 0, 0, 14900],
            'US customer' => ['US', null, VatCalculator::OUTSIDE_EU, 0, 0, 14900],
            'UK is outside the EU' => ['GB', 'GB123456789', VatCalculator::OUTSIDE_EU, 0, 0, 14900],
            'Swiss company' => ['CH', 'CHE123456789', VatCalculator::OUTSIDE_EU, 0, 0, 14900],
            'lowercase country code' => ['nl', null, VatCalculator::EU_PRIVATE, 21, 3129, 18029],
            'empty VAT number counts as private' => ['NL', '  ', VatCalculator::EU_PRIVATE, 21, 3129, 18029],
        ];
    }

    /** Invoice 2026-0015 went out with 21% to a Dutch company with a VAT number and needed a credit note. */
    public function test_the_2026_0015_mistake_is_now_impossible(): void
    {
        $result = VatCalculator::calculate(14900, 'NL', 'NL861234567B01');

        $this->assertSame(VatCalculator::REVERSE_CHARGE, $result['rule']);
        $this->assertSame(0, $result['vat_cents']);
        $this->assertSame(14900, $result['total_cents']);
        $this->assertSame('VAT reverse charged', $result['note']);
        $this->assertNotSame(18029, $result['total_cents']);
    }

    public function test_known_amounts_from_the_invoice_register(): void
    {
        $this->assertSame(18029, VatCalculator::calculate(14900, 'BE', null)['total_cents']); // yearly € 180,29
        $this->assertSame(72479, VatCalculator::calculate(59900, 'BE', null)['total_cents']); // team € 724,79
        $this->assertSame(4719, VatCalculator::calculate(3900, 'FR', null)['total_cents']);   // single € 47,19
        $this->assertSame(1815, VatCalculator::calculate(1500, 'BE', null)['total_cents']);   // monthly € 18,15
    }

    public function test_rounding_is_half_up(): void
    {
        // 21% of 4950 = 1039.5 → 1040
        $this->assertSame(1040, VatCalculator::calculate(4950, 'BE', null)['vat_cents']);
    }

    public function test_vat_number_format(): void
    {
        $this->assertSame('NL861234567B01', VatCalculator::normalizeVatNumber(' nl 8612.34.567 b01 '));
        $this->assertNull(VatCalculator::normalizeVatNumber(''));
        $this->assertTrue(VatCalculator::vatNumberMatchesCountry('NL861234567B01', 'NL'));
        $this->assertTrue(VatCalculator::vatNumberMatchesCountry('EL123456789', 'GR'));
        $this->assertFalse(VatCalculator::vatNumberMatchesCountry('DE123456789', 'NL'));
        $this->assertFalse(VatCalculator::vatNumberMatchesCountry('NL1', 'NL'));
    }
}
