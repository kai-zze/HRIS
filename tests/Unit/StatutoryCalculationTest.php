<?php

namespace Tests\Unit;

use App\Models\Entity;
use App\Services\Concerns\SanitizesCsvValues;
use App\Services\PayrollComputationService;
use Tests\TestCase;

class StatutoryCalculationTest extends TestCase
{
    public function test_withholding_tax_returns_zero_for_zero_or_negative_taxable_income(): void
    {
        $service = app(PayrollComputationService::class);

        $this->assertSame(0.00, $service->calculateWithholdingTax(0.00, 'semi-monthly'));
        $this->assertSame(0.00, $service->calculateWithholdingTax(-500.00, 'monthly'));
    }

    public function test_csv_formula_sanitizer_neutralizes_dangerous_prefixes(): void
    {
        $sanitizer = new class
        {
            use SanitizesCsvValues;

            public function clean(mixed $value): string
            {
                return $this->sanitizeCsvValue($value);
            }
        };

        $this->assertSame("'=CMD|'/C calc'!A0", $sanitizer->clean("=CMD|'/C calc'!A0"));
        $this->assertSame("'+1234", $sanitizer->clean('+1234'));
        $this->assertSame("'-1234", $sanitizer->clean('-1234'));
        $this->assertSame("'@SUM(A1)", $sanitizer->clean('@SUM(A1)'));
        $this->assertSame('Juan Dela Cruz', $sanitizer->clean('Juan Dela Cruz'));
    }

    public function test_entity_identifier_masking_hides_leading_characters(): void
    {
        $this->assertSame('—', Entity::maskIdentifier(null));
        $this->assertSame('••••••••9012', Entity::maskIdentifier('123456789012'));
    }
}
