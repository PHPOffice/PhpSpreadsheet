<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Worksheet;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Protection;
use PHPUnit\Framework\TestCase;

class CellXfIndexTest extends TestCase
{
    public function testMissingCellReportsInheritedIndexWithoutBeingCreated(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getStyle('3:3')->getFont()->setBold(true);
        $sheet->getStyle('B:B')->getFont()->setItalic(true);
        $rowXf = (int) $sheet->getRowDimension(3)->getXfIndex();
        $columnXf = $sheet->getColumnDimension('B')->getXfIndex();

        self::assertSame(0, $sheet->getCellXfIndex('A1'));
        self::assertSame($rowXf, $sheet->getCellXfIndex('A3'));
        self::assertSame($columnXf, $sheet->getCellXfIndex('B1'));
        self::assertSame($rowXf, $sheet->getCellXfIndex('B3'));
        self::assertSame([], $sheet->getCoordinates());
        $spreadsheet->disconnectWorksheets();
    }

    public function testSetCreatesCellOnlyWhenIndexChanges(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellXfIndex('A1', 0);
        self::assertFalse($sheet->cellExists('A1'));

        $sheet->setCellXfIndex('A1', 1);
        self::assertSame(1, $sheet->getCell('A1')->getXfIndex());
        $spreadsheet->disconnectWorksheets();
    }

    public function testStylingRangeWithUnchangedStyleCreatesNoCells(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->getStyle('A1:C3')->getFont()->setBold(false);
        self::assertSame([], $sheet->getCoordinates());

        $sheet->getStyle('A1:C3')->getFont()->setBold(true);
        self::assertCount(9, $sheet->getCoordinates());
        self::assertTrue($sheet->getStyle('C3')->getFont()->getBold());
        $spreadsheet->disconnectWorksheets();
    }

    public function testMissingCellLockFollowsDefaultStyle(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getProtection()->setSheet(true);
        self::assertTrue($sheet->isCellLocked('A1'));

        $spreadsheet->getCellXfByIndex(0)->getProtection()->setLocked(Protection::PROTECTION_UNPROTECTED);
        self::assertFalse($sheet->isCellLocked('A1'));
        self::assertFalse($sheet->cellExists('A1'));
        $spreadsheet->disconnectWorksheets();
    }

    public function testStylingRangeKeepsRowStyleOfMissingCells(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getStyle('2:2')->getFont()->setBold(true);

        $sheet->getStyle('A1:B2')->getFont()->setItalic(true);

        self::assertFalse($sheet->getStyle('A1')->getFont()->getBold());
        self::assertTrue($sheet->getStyle('A1')->getFont()->getItalic());
        self::assertTrue($sheet->getStyle('B2')->getFont()->getBold());
        self::assertTrue($sheet->getStyle('B2')->getFont()->getItalic());
        $spreadsheet->disconnectWorksheets();
    }
}
