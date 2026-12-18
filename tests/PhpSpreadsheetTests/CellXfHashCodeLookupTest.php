<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Style;
use PHPUnit\Framework\TestCase;

class CellXfHashCodeLookupTest extends TestCase
{
    public function testFindsStylesAddedAfterFirstLookup(): void
    {
        $spreadsheet = new Spreadsheet();
        $bold = $this->addBoldStyle($spreadsheet);

        self::assertSame($bold, $spreadsheet->getCellXfByHashCode($bold->getHashCode()));
        $italic = new Style();
        $italic->getFont()->setItalic(true);
        $spreadsheet->addCellXf($italic);

        self::assertSame($italic, $spreadsheet->getCellXfByHashCode($italic->getHashCode()));
        self::assertFalse($spreadsheet->getCellXfByHashCode('no such hash'));
        $spreadsheet->disconnectWorksheets();
    }

    public function testFindsStyleAfterItIsChangedInPlace(): void
    {
        $spreadsheet = new Spreadsheet();
        $bold = $this->addBoldStyle($spreadsheet);
        $oldHashCode = $bold->getHashCode();
        self::assertSame($bold, $spreadsheet->getCellXfByHashCode($oldHashCode));

        $bold->getFont()->setBold(false)->setUnderline(true);

        self::assertFalse($spreadsheet->getCellXfByHashCode($oldHashCode));
        $spreadsheet->disconnectWorksheets();
    }

    public function testFindsStyleAfterCollectionIsReindexed(): void
    {
        $spreadsheet = new Spreadsheet();
        $bold = $this->addBoldStyle($spreadsheet);
        $italic = new Style();
        $italic->getFont()->setItalic(true);
        $spreadsheet->addCellXf($italic);
        self::assertSame($italic, $spreadsheet->getCellXfByHashCode($italic->getHashCode()));

        $spreadsheet->removeCellXfByIndex($bold->getIndex());

        self::assertSame($italic, $spreadsheet->getCellXfByHashCode($italic->getHashCode()));
        self::assertFalse($spreadsheet->getCellXfByHashCode($bold->getHashCode()));
        $spreadsheet->disconnectWorksheets();
    }

    public function testRepeatedStylesReuseOneCellXf(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        for ($row = 1; $row <= 20; ++$row) {
            $sheet->getStyle("A{$row}")->getFont()->getColor()->setRGB(sprintf('%06X', $row));
            $sheet->getStyle("B{$row}")->getFont()->getColor()->setRGB(sprintf('%06X', $row));
        }

        self::assertCount(21, $spreadsheet->getCellXfCollection());
        self::assertSame($sheet->getCell('A7')->getXfIndex(), $sheet->getCell('B7')->getXfIndex());
        $spreadsheet->disconnectWorksheets();
    }

    private function addBoldStyle(Spreadsheet $spreadsheet): Style
    {
        $bold = new Style();
        $bold->getFont()->setBold(true);
        $spreadsheet->addCellXf($bold);

        return $bold;
    }
}
