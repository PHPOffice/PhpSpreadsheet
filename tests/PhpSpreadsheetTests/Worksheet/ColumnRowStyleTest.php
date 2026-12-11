<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Worksheet;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\TestCase;

class ColumnRowStyleTest extends TestCase
{
    public function testColumnStyle(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $columnStyle = $sheet->getStyle('B:C');
        $columnStyle->applyFromArray([
            'font' => ['name' => 'Who knows'],
        ]);
        self::assertSame(
            'Who knows',
            $sheet->getColumnStyle('B')?->getFont()->getName()
        );
        self::assertSame(
            'Who knows',
            $sheet->getColumnStyle('C')?->getFont()->getName()
        );
        self::assertNull(
            $sheet->getColumnStyle('A')?->getFont()->getName()
        );
        self::assertNull(
            $sheet->getColumnStyle('D')?->getFont()->getName()
        );

        $spreadsheet->disconnectWorksheets();
    }

    public function testRowStyle(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $rowStyle = $sheet->getStyle('2:3');
        $rowStyle->applyFromArray([
            'font' => ['name' => 'Who knows'],
        ]);
        self::assertSame(
            'Who knows',
            $sheet->getRowStyle(2)?->getFont()->getName()
        );
        self::assertSame(
            'Who knows',
            $sheet->getRowStyle(3)?->getFont()->getName()
        );
        self::assertNull(
            $sheet->getRowStyle(1)?->getFont()->getName()
        );
        self::assertNull(
            $sheet->getRowStyle(4)?->getFont()->getName()
        );

        $spreadsheet->disconnectWorksheets();
    }

    public function testColumnStyleMergesIntoExistingCells(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('B2', 1);
        $sheet->setCellValue('C5', 2);
        $sheet->setCellValue('D2', 3);
        $sheet->getStyle('B2')->getFont()->setItalic(true);

        $sheet->getStyle('B:C')->getFont()->setBold(true);

        self::assertTrue($sheet->getStyle('B2')->getFont()->getBold());
        self::assertTrue($sheet->getStyle('B2')->getFont()->getItalic());
        self::assertTrue($sheet->getStyle('C5')->getFont()->getBold());
        self::assertFalse($sheet->getStyle('C5')->getFont()->getItalic());
        self::assertFalse($sheet->getStyle('D2')->getFont()->getBold());
        self::assertSame(['B2', 'D2', 'C5'], $sheet->getCoordinates());

        $spreadsheet->disconnectWorksheets();
    }

    public function testRowStyleMergesIntoExistingCells(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('B2', 1);
        $sheet->setCellValue('E3', 2);
        $sheet->setCellValue('B4', 3);
        $sheet->getStyle('B2')->getFont()->setItalic(true);

        $sheet->getStyle('2:3')->getFont()->setBold(true);

        self::assertTrue($sheet->getStyle('B2')->getFont()->getBold());
        self::assertTrue($sheet->getStyle('B2')->getFont()->getItalic());
        self::assertTrue($sheet->getStyle('E3')->getFont()->getBold());
        self::assertFalse($sheet->getStyle('E3')->getFont()->getItalic());
        self::assertFalse($sheet->getStyle('B4')->getFont()->getBold());
        self::assertSame(['B2', 'E3', 'B4'], $sheet->getCoordinates());

        $spreadsheet->disconnectWorksheets();
    }
}
