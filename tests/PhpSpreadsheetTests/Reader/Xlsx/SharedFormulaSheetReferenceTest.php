<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Xlsx;

use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PHPUnit\Framework\TestCase;

class SharedFormulaSheetReferenceTest extends TestCase
{
    /**
     * Sheets S and Q have 1, 2, 3 in column A and formulas in row 1 that are
     * shared by rows 1 to 3 of their column. Sheets Data and My Data have
     * 10, 20, 30, 40 and 100, 200, 300, 400 in column A.
     */
    private static string $testbook = 'tests/data/Reader/XLSX/sharedFormulaSheetReference.xlsx';

    public function testPreliminaries(): void
    {
        $data = file_get_contents('zip://' . self::$testbook . '#xl/worksheets/sheet1.xml');
        // confirm that the file contains shared formulas
        self::assertIsString($data);
        self::assertStringContainsString('<c r="B1"><f t="shared" ref="B1:B3" si="0">', $data);
        self::assertStringContainsString('<c r="B2"><f t="shared" si="0"/></c>', $data);
    }

    public function testSheetQualifiedReferencesAreShifted(): void
    {
        $spreadsheet = (new Xlsx())->load(self::$testbook);
        $sheet = $spreadsheet->getSheetByNameOrThrow('S');
        self::assertSame([
            [1, '=Data!A1*1', "='My Data'!A1*1", '=SUM(Data!A1:A2)', '=Data!$A$1', '=Data!$A1+Data!A$1', '=A1+Data!A1'],
            [2, '=Data!A2*1', "='My Data'!A2*1", '=SUM(Data!A2:A3)', '=Data!$A$1', '=Data!$A2+Data!A$1', '=A2+Data!A2'],
            [3, '=Data!A3*1', "='My Data'!A3*1", '=SUM(Data!A3:A4)', '=Data!$A$1', '=Data!$A3+Data!A$1', '=A3+Data!A3'],
        ], $sheet->toArray(null, false, false));
        self::assertSame([
            [1, 10, 100, 30, 10, 20, 11],
            [2, 20, 200, 50, 10, 30, 22],
            [3, 30, 300, 70, 10, 40, 33],
        ], $sheet->toArray(null, true, false));
        $spreadsheet->disconnectWorksheets();
    }

    public function testTextInQuotesIsNotShifted(): void
    {
        $spreadsheet = (new Xlsx())->load(self::$testbook);
        $sheet = $spreadsheet->getSheetByNameOrThrow('Q');
        self::assertSame([
            [1, '=IF(Data!A1="A1","B2","Data!C3")', '="12:30"&A1'],
            [2, '=IF(Data!A2="A1","B2","Data!C3")', '="12:30"&A2'],
            [3, '=IF(Data!A3="A1","B2","Data!C3")', '="12:30"&A3'],
        ], $sheet->toArray(null, false, false));
        $spreadsheet->disconnectWorksheets();
    }
}
