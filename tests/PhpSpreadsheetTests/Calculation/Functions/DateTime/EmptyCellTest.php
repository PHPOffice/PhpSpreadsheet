<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\DateTime;

use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * An empty cell is 0 in a calculation.
 */
class EmptyCellTest extends TestCase
{
    #[DataProvider('providerEmptyCell')]
    public function testEmptyCell(int|float|string $expectedResult, string $formula): void
    {
        $spreadsheet = new Spreadsheet();
        $worksheet = $spreadsheet->getActiveSheet();
        $worksheet->setCellValue('A1', 45000); // 15 March 2023
        $worksheet->setCellValue('C1', $formula);

        // B1 is empty
        self::assertEquals($expectedResult, $worksheet->getCell('C1')->getCalculatedValue());
        $spreadsheet->disconnectWorksheets();
    }

    /** @return array<array{float|int|string, string}> */
    public static function providerEmptyCell(): array
    {
        return [
            [1, '=DATE(B1,1,1)'], // 1 January 1900
            [45275, '=DATE(2024,B1,15)'], // 15 December 2023
            [45351, '=DATE(2024,3,B1)'], // 29 February 2024
            [45351, '=DATE(2024,3,)'],
            [ExcelError::NAN(), '=DATE(B1,B1,B1)'],
            [45000, '=EDATE(A1,B1)'],
            [45000, '=EDATE(A1,)'],
            [45016, '=EOMONTH(A1,B1)'], // 31 March 2023
            [45000, '=WORKDAY(A1,B1)'],
            [45000, '=DAYS(A1,B1)'],
            [45000, '=DAYS(A1,0)'],
            [-45000, '=DAYS(B1,A1)'],
            [0, '=DAYS(B1,B1)'],
        ];
    }
}
