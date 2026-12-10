<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Writer\Xlsx;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PHPUnit\Framework\TestCase;

class ColumnRangeTest extends TestCase
{
    public function testAdjacentColumnsWithMatchingAttributesShareOneRange(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        foreach (['D', 'E', 'F', 'G', 'I', 'J'] as $column) {
            $sheet->getColumnDimension($column)->setWidth(12);
        }
        $sheet->getColumnDimension('F')->setVisible(false);

        $xml = (new Xlsx($spreadsheet))->getWriterPartWorksheet()->writeWorksheet($sheet);
        $spreadsheet->disconnectWorksheets();

        self::assertSame(4, substr_count($xml, '<col '));
        self::assertStringContainsString('<col min="4" max="5"', $xml);
        self::assertStringContainsString('<col min="6" max="6" width="12" hidden="true"', $xml);
        self::assertStringContainsString('<col min="7" max="7"', $xml);
        self::assertStringContainsString('<col min="9" max="10"', $xml);
    }
}
