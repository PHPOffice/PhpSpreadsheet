<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\Statistical;

use PhpOffice\PhpSpreadsheet\Calculation\Statistical;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

// TODO Run test in spreadsheet context.
class TrendTest extends TestCase
{
    /**
     * @param mixed[] $yValues
     * @param mixed[] $xValues
     * @param null|mixed[] $newValues
     */
    #[DataProvider('providerGROWTH')]
    public function testTREND(mixed $expectedResult, array $yValues, array $xValues, ?array $newValues = null, ?bool $const = null): void
    {
        if ($newValues === null) {
            $result = Statistical\Trends::TREND($yValues, $xValues);
        } elseif ($const === null) {
            $result = Statistical\Trends::TREND($yValues, $xValues, $newValues);
        } else {
            $result = Statistical\Trends::TREND($yValues, $xValues, $newValues, $const);
        }

        self::assertEqualsWithDelta($expectedResult, $result, 1E-12);
    }

    public static function providerGROWTH(): array
    {
        return require 'tests/data/Calculation/Statistical/TREND.php';
    }

    public function testTrendInFormulas(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([[1, 10], [2, 12], [3, 15], [4, 19], [5, 22]]);
        $sheet->setCellValue('D1', '=SUM(TREND(B1:B5,A1:A5,{6,7}))');
        $sheet->setCellValue('D2', '=TREND(B1:B5,A1:A5,6)');

        self::assertEqualsWithDelta(52.9, $sheet->getCell('D1')->getCalculatedValue(), 1E-12);
        self::assertEqualsWithDelta(24.9, $sheet->getCell('D2')->getCalculatedValue(), 1E-12);
        $spreadsheet->disconnectWorksheets();
    }
}
