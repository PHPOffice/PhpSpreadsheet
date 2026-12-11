<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\Statistical;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;

class ConfidenceTest extends AllSetupTeardown
{
    #[\PHPUnit\Framework\Attributes\DataProvider('providerCONFIDENCE')]
    public function testCONFIDENCE(mixed $expectedResult, mixed ...$args): void
    {
        $this->runTestCaseReference('CONFIDENCE', $expectedResult, ...$args);
    }

    public static function providerCONFIDENCE(): array
    {
        return require 'tests/data/Calculation/Statistical/CONFIDENCE.php';
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('providerConfidenceArray')]
    public function testConfidenceArray(array $expectedResult, string $alpha, string $stdDev, string $size): void
    {
        $calculation = Calculation::getInstance();

        $formula = "=CONFIDENCE({$alpha}, {$stdDev}, {$size})";
        $result = $calculation->calculateFormula($formula);
        self::assertEqualsWithDelta($expectedResult, $result, 1.0e-14);
    }

    public static function providerConfidenceArray(): array
    {
        return [
            'row/column vectors' => [
                [
                    [0.3326169178439226, 0.6929519121748389, 1.3859038243496777],
                    [0.23519567814480644, 0.48999099613501346, 0.9799819922700269],
                ],
                '0.05',
                '{1.2, 2.5, 5}',
                '{50; 100}',
            ],
        ];
    }
}
