<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Collection;

use PhpOffice\PhpSpreadsheet\Exception as PhpSpreadsheetException;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CellsMoveTest extends TestCase
{
    public function testMove(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([[1, 2], [3, 4]]);
        $cells = $sheet->getCellCollection();
        $cells->move('A2', 'C1');
        self::assertSame(['A1', 'B1', 'C1', 'B2'], $cells->getSortedCoordinates());
        self::assertSame(3, $sheet->getCell('C1')->getValue());
        self::assertSame('C1', $sheet->getCell('C1')->getCoordinate());
        self::assertFalse($sheet->cellExists('A2'));
        $spreadsheet->disconnectWorksheets();
    }

    /** @return array<string, array{string, string}> */
    public static function providerBadMove(): array
    {
        return ['from does not exist' => ['D9', 'D10'], 'to is in use' => ['A1', 'B1'], 'same cell' => ['A1', 'A1']];
    }

    #[DataProvider('providerBadMove')]
    public function testBadMove(string $from, string $to): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([[1, 2]]);

        try {
            $sheet->getCellCollection()->move($from, $to);
            self::fail('Expected exception');
        } catch (PhpSpreadsheetException $e) {
            self::assertStringContainsString('Unable to move', $e->getMessage());
        }
        self::assertSame([[1, 2]], $sheet->toArray(null, false, false));
        $spreadsheet->disconnectWorksheets();
    }

    public function testRemoveRowsIncludesFirstAndLastColumns(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        for ($row = 1; $row <= 5; ++$row) {
            $sheet->setCellValue("A$row", $row);
            $sheet->setCellValue("XFD$row", $row);
        }
        $cells = $sheet->getCellCollection();
        $cells->removeRows(2, 2);
        self::assertSame(['A1', 'XFD1', 'A4', 'XFD4', 'A5', 'XFD5'], $cells->getSortedCoordinates());
        $cells->removeRow(4);
        self::assertSame(['A1', 'XFD1', 'A5', 'XFD5'], $cells->getSortedCoordinates());
        $spreadsheet->disconnectWorksheets();
    }

    public function testRemoveRowsBadRow(): void
    {
        $spreadsheet = new Spreadsheet();
        $this->expectException(PhpSpreadsheetException::class);
        $spreadsheet->getActiveSheet()->getCellCollection()->removeRows(0, 1);
    }
}
