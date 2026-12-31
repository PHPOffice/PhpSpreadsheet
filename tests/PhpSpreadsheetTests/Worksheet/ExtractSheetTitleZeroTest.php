<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Worksheet;

use PhpOffice\PhpSpreadsheet\Calculation\Exception as CalcException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\Attributes\DataProvider;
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

    #[DataProvider('providerInvalidTimestampFormulas')]
    public function testInvalidTimestampFormulaThrowsInternalCalculationError(string $formula): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', $formula);
        $this->expectException(CalcException::class);
        $this->expectExceptionMessage('internal error');

        try {
            $sheet->getCell('A1')->getCalculatedValue();
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    public static function providerInvalidTimestampFormulas(): array
    {
        return [
            'zero after colon' => ['=1900-01-01T00:00:00Z'],
            'positive value after colon' => ['=1900-01-01T01:01:01Z'],
        ];
    }
}
