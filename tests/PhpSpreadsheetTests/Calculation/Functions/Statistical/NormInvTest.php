<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\Statistical;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;

class NormInvTest extends AllSetupTeardown
{
    #[\PHPUnit\Framework\Attributes\DataProvider('providerNORMINV')]
    public function testNORMINV(mixed $expectedResult, mixed ...$args): void
    {
        $this->runTestCases('NORMINV', $expectedResult, ...$args);
    }

    public static function providerNORMINV(): array
    {
        return require 'tests/data/Calculation/Statistical/NORMINV.php';
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('providerNormInvArray')]
    public function testNormInvArray(array $expectedResult, string $probabilities, string $mean, string $stdDev): void
    {
        $calculation = Calculation::getInstance();

        $formula = "=NORMINV({$probabilities}, {$mean}, {$stdDev})";
        $result = $calculation->calculateFormula($formula);
        self::assertEqualsWithDelta($expectedResult, $result, 1.0e-14);
    }

    public static function providerNormInvArray(): array
    {
        return [
            'row/column vectors' => [
                [
                    [2.6510204996078364, 4.651020499607837],
                    [1.9765307494117543, 3.9765307494117543],
                    [-0.7214282513725729, 1.278571748627427],
                ],
                '0.25',
                '{4, 6}',
                '{2; 3; 7}',
            ],
        ];
    }
}
