<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Worksheet;

use PhpOffice\PhpSpreadsheet\Calculation\Exception as CalcException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\TestCase;

class ExtractSheetTitleZeroTest extends TestCase
{
    public function testZeroIsNotEmpty(): void
    {
        self::assertSame(['', '0'], Worksheet::extractSheetTitle('0', true));
        self::assertSame('', Worksheet::extractSheetTitle('0'));
        self::assertSame(['Sheet', '0'], Worksheet::extractSheetTitle('Sheet!0', true));
        self::assertSame([null, null], Worksheet::extractSheetTitle('', true));
        self::assertNull(Worksheet::extractSheetTitle(null));
    }

    public function testFormulaWithZeroAfterColonIsCalculationException(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', '=1900-01-01T00:00:00Z');
        // was TypeError: Spreadsheet::getSheetByName(null)
        $this->expectException(CalcException::class);

        try {
            $sheet->getCell('A1')->getCalculatedValue();
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }
}
