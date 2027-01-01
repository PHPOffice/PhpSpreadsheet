<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\Statistical;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;

class PhiTest extends AllSetupTeardown
{
    #[\PHPUnit\Framework\Attributes\DataProvider('providerPHI')]
    public function testPHI(mixed $expectedResult, mixed ...$args): void
    {
        $this->runTestCases('PHI', $expectedResult, ...$args);
    }

    public static function providerPHI(): array
    {
        return require 'tests/data/Calculation/Statistical/PHI.php';
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('providerPhiArray')]
    public function testPhiArray(array $expectedResult, string $values): void
    {
        $calculation = Calculation::getInstance();

        $formula = "=PHI({$values})";
        $result = $calculation->calculateFormula($formula);
        self::assertEqualsWithDelta($expectedResult, $result, 1.0e-14);
    }

    public static function providerPhiArray(): array
    {
        return [
            'matrix' => [
                [
                    [0.12951759566589174, 0.28969155276148273, 0.3910426939754559],
                    [0.3011374321548044, 0.1826490853890219, 0.0],
                ],
                '{-1.5, -0.8, 0.2; 0.75, 1.25, 12.5}',
            ],
        ];
    }
}
