<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\LookupRef;

use PhpOffice\PhpSpreadsheet\NamedRange;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\TestCase;

class OffsetIndirectIssue4403Test extends TestCase
{
    private static string $file = 'tests/data/Reader/XLSX/issue.4403.xlsx';

    public function testPreliminaries(): void
    {
        $file = 'zip://';
        $file .= self::$file;
        $file .= '#xl/worksheets/sheet1.xml';
        $data = file_get_contents($file) ?: '';
        self::assertStringContainsString('OFFSET(INDIRECT(A6),7,2)', $data);
    }

    public function testOffsetIndirectNamedRange(): void
    {
        $reader = new XlsxReader();
        $spreadsheet = $reader->load(self::$file);
        $namedRange = $spreadsheet->getNamedRange('RESULTCELL');
        self::assertInstanceOf(NamedRange::class, $namedRange);
        self::assertSame(['Feuil1!D1'], $namedRange->getCellsInRange());
        $worksheet = $namedRange->getWorksheet();
        self::assertInstanceOf(Worksheet::class, $worksheet);
        $cell = $worksheet->getCell('D1');
        self::assertSame('=OFFSET(INDIRECT(A6),7,2)', $cell->getValue());
        self::assertSame('Hello', $cell->getCalculatedValue());
        $spreadsheet->disconnectWorksheets();
    }
}
