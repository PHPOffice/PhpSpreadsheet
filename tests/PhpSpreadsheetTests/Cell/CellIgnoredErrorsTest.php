<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Cell;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\TestCase;

class CellIgnoredErrorsTest extends TestCase
{
    public function testCreatedOnlyWhenRequested(): void
    {
        $spreadsheet = new Spreadsheet();
        $cell = $spreadsheet->getActiveSheet()->getCell('A1');
        $cell->setValue('text');
        self::assertFalse($cell->hasIgnoredErrors());

        $ignoredErrors = $cell->getIgnoredErrors();
        self::assertFalse($ignoredErrors->getNumberStoredAsText());
        self::assertTrue($cell->hasIgnoredErrors());
        self::assertSame($ignoredErrors, $cell->getIgnoredErrors());
        $spreadsheet->disconnectWorksheets();
    }

    public function testRetainedAfterMovingToAnotherCell(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'text');
        $sheet->setCellValue('B1', 'text');
        $sheet->getCell('A1')->getIgnoredErrors()->setNumberStoredAsText(true);
        self::assertFalse($sheet->getCell('B1')->hasIgnoredErrors());
        self::assertTrue($sheet->getCell('A1')->getIgnoredErrors()->getNumberStoredAsText());
        $spreadsheet->disconnectWorksheets();
    }

    public function testCloneIsIndependent(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'text');
        $sheet->setCellValue('B1', 'text');
        $sheet->getCell('A1')->getIgnoredErrors()->setFormula(true);
        $copy = clone $sheet;

        self::assertFalse($copy->getCell('B1')->hasIgnoredErrors());
        self::assertTrue($copy->getCell('A1')->getIgnoredErrors()->getFormula());
        $copy->getCell('A1')->getIgnoredErrors()->setFormula(false);
        self::assertTrue($sheet->getCell('A1')->getIgnoredErrors()->getFormula());
        $spreadsheet->disconnectWorksheets();
    }
}
