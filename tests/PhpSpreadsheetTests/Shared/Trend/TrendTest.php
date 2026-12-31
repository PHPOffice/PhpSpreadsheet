<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Shared\Trend;

use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;
use PhpOffice\PhpSpreadsheet\Shared\Trend\Trend;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TrendTest extends TestCase
{
    public function testXValuesDefaultToSequence(): void
    {
        $result = Trend::calculate(Trend::TREND_LINEAR, [5.0, 7.0, 9.0]);

        self::assertEquals([1, 2, 3], $result->getXValues());
        self::assertEqualsWithDelta(2.0, $result->getSlope(), 1.0E-8);
        self::assertEqualsWithDelta(3.0, $result->getIntersect(), 1.0E-8);
    }

    public function testWithoutConstantForcesLineThroughOrigin(): void
    {
        $yValues = [5.0, 7.0, 9.0];
        $xValues = [1.0, 2.0, 3.0];

        $withConstant = Trend::calculate(Trend::TREND_LINEAR, $yValues, $xValues);
        $withoutConstant = Trend::calculate(Trend::TREND_LINEAR, $yValues, $xValues, false);

        self::assertEqualsWithDelta(3.0, $withConstant->getIntersect(), 1.0E-8);
        self::assertSame(0.0, $withoutConstant->getIntersect());
        self::assertEqualsWithDelta(46 / 14, $withoutConstant->getSlope(), 1.0E-8);
    }

    #[DataProvider('providerPolynomialTypes')]
    public function testPolynomialsAreNotImplemented(string $trendType): void
    {
        $this->expectException(SpreadsheetException::class);
        $this->expectExceptionMessage('Polynomial Best Fit not yet implemented');

        Trend::calculate($trendType, [1.0, 4.0, 9.0, 16.0], [1.0, 2.0, 3.0, 4.0]);
    }

    /** @return array<array{string}> */
    public static function providerPolynomialTypes(): array
    {
        return [
            [Trend::TREND_POLYNOMIAL_2],
            [Trend::TREND_POLYNOMIAL_3],
            [Trend::TREND_POLYNOMIAL_4],
            [Trend::TREND_POLYNOMIAL_5],
            [Trend::TREND_POLYNOMIAL_6],
        ];
    }
}
