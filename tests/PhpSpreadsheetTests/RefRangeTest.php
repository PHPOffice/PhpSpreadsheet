<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests;

use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\TestCase;

class RefRangeTest extends TestCase
{
    #[\PHPUnit\Framework\Attributes\DataProvider('providerRefRange')]
    public function testRefRange(int|string $expectedResult, string $rangeString): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getCell('A1')->setValue("=SUM($rangeString)");
        self::assertSame($expectedResult, $sheet->getCell('A1')->getCalculatedValue());
        $spreadsheet->disconnectWorksheets();
    }

    public static function providerRefRange(): array
    {
        return [
            'normal range' => [0, 'B1:B2'],
            'ref as end of range' => ['#REF!', 'B1:#REF!'],
            'ref as start of range' => ['#REF!', '#REF!:B2'],
            'ref as both parts of range' => ['#REF!', '#REF!:#REF!'],
            'using indirect for ref' => ['#REF!', 'B1:INDIRECT("XYZ")'],
        ];
    }

    public function testRefRangeRead(): void
    {
        $reader = new Xlsx();
        $spreadsheet = $reader->load('tests/data/Reader/XLSX/issue.3453.xlsx');
        $sheet = $spreadsheet->getActiveSheet();
        self::assertSame(0, $sheet->getCell('H1')->getCalculatedValue());
        self::assertSame('#REF!', $sheet->getCell('H2')->getCalculatedValue());
        $spreadsheet->disconnectWorksheets();
    }

    /**
     * When the operand on the right of the range operator returns a value but no
     * reference, the engine falls back to anchoring the end of the range on the
     * cell holding the formula.
     *
     * INDIRECT() used to take that fallback path. Now that it passes its
     * reference on, the range is the one it names, which is what the second half
     * of this test pins. The first half pins the fallback itself, still reached
     * by functions such as SEQUENCE() that return an array and no reference; the
     * 4x4 range it produces is the fallback's own doing rather than a result
     * checked against Excel, and is recorded here so that changing it is a
     * deliberate act.
     */
    public function testRangeEndWithoutReference(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([[1, 2, 3], [4, 5, 6], [7, 8, 9]], null, 'A1');

        // Range ends on the array, so it falls back to the formula cell: A1:D4.
        $sheet->setCellValue('D4', '=ROWS(A1:SEQUENCE(3))');
        $sheet->setCellValue('D5', '=COLUMNS(A1:SEQUENCE(3))');
        self::assertSame(4, $sheet->getCell('D4')->getCalculatedValue());
        self::assertSame(4, $sheet->getCell('D5')->getCalculatedValue());

        // INDIRECT passes its reference on, so the range is the one it names.
        $sheet->setCellValue('D6', '=ROWS(A1:INDIRECT("C3"))');
        $sheet->setCellValue('D7', '=COLUMNS(A1:INDIRECT("C3"))');
        self::assertSame(3, $sheet->getCell('D6')->getCalculatedValue());
        self::assertSame(3, $sheet->getCell('D7')->getCalculatedValue());

        $spreadsheet->disconnectWorksheets();
    }
}
