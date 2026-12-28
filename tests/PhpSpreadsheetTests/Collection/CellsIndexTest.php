<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Collection;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\TestCase;

class CellsIndexTest extends TestCase
{
    public function testSortedOrderAfterUpdatesAndAdditions(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('B2', 1);
        $sheet->setCellValue('A1', 2);
        $cells = $sheet->getCellCollection();
        self::assertSame(['A1', 'B2'], $cells->getSortedCoordinates());
        self::assertSame([1, 16386], $cells->getSortedCoordinatesInt());

        // Overwriting an existing cell leaves the index alone.
        $sheet->setCellValue('B2', 3);
        self::assertSame(['A1', 'B2'], $cells->getSortedCoordinates());
        self::assertSame(3, $sheet->getCell('B2')->getValue());

        // Adding a new cell must invalidate the sorted lists.
        $sheet->setCellValue('B1', 4);
        self::assertSame(['A1', 'B1', 'B2'], $cells->getSortedCoordinates());
        self::assertSame([1, 2, 16386], $cells->getSortedCoordinatesInt());
        $spreadsheet->disconnectWorksheets();
    }

    public function testDeletedCellCanBeAddedAgain(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 1);
        $sheet->setCellValue('B1', 2);
        $cells = $sheet->getCellCollection();
        self::assertSame(['A1', 'B1'], $cells->getSortedCoordinates());
        $cells->delete('A1');
        self::assertSame(['B1'], $cells->getSortedCoordinates());
        $sheet->setCellValue('A1', 5);
        self::assertSame(['A1', 'B1'], $cells->getSortedCoordinates());
        self::assertSame(5, $sheet->getCell('A1')->getValue());
        $spreadsheet->disconnectWorksheets();
    }
}
