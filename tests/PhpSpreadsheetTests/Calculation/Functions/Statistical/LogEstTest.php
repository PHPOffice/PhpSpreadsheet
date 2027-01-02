<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\Statistical;

use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;
use PhpOffice\PhpSpreadsheet\Calculation\Statistical;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// TODO run test in spreadsheet context
class LogEstTest extends TestCase
{
    /**
     * @param mixed[] $yValues
     * @param null|mixed[] $xValues
     */
    #[DataProvider('providerLOGEST')]
    public function testLOGEST(array $expectedResult, array $yValues, ?array $xValues, mixed $const, mixed $stats): void
    {
        $result = Statistical\Trends::LOGEST($yValues, $xValues, $const, $stats);
        self::assertIsArray($result);

        $elements = count($expectedResult);
        for ($element = 0; $element < $elements; ++$element) {
            self::assertEqualsWithDelta($expectedResult[$element], $result[$element], 1E-12);
        }
    }

    public static function providerLOGEST(): array
    {
        return require 'tests/data/Calculation/Statistical/LOGEST.php';
    }

    public function testStats(): void
    {
        $yValues = [3, 10, 3, 6, 8, 12, 1, 4, 9, 14];
        $xValues = [8, 2, 11, 6, 5, 4, 12, 9, 6, 1];

        // The other statistics don't match Excel yet, so they aren't checked here
        $result = Statistical\Trends::LOGEST($yValues, $xValues, true, true);
        self::assertIsArray($result);
        self::assertCount(5, $result);
        self::assertEqualsWithDelta([0.8135120728565, 20.671878197178], $result[0], 1E-12);
        self::assertIsArray($result[3]);
        self::assertEquals(8, $result[3][1], 'degrees of freedom');

        $result = Statistical\Trends::LOGEST($yValues, $xValues, false, true);
        self::assertIsArray($result);
        self::assertEqualsWithDelta([1.1743674215053, 1.0], $result[0], 1E-12);
        self::assertIsArray($result[1]);
        self::assertSame(ExcelError::NA(), $result[1][1]);
        self::assertIsArray($result[3]);
        self::assertEquals(9, $result[3][1], 'degrees of freedom');
    }

    public function testNegativeY(): void
    {
        self::assertSame(ExcelError::NAN(), Statistical\Trends::LOGEST([1, -2, 3], [1, 2, 3]));
    }

    public function testMismatchedCounts(): void
    {
        self::assertSame(ExcelError::NA(), Statistical\Trends::LOGEST([1, 2, 3], [1, 2]));
    }
}
