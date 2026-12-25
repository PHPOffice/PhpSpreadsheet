<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ReferenceHelperPrintTitlesTest extends TestCase
{
    private Spreadsheet $spreadsheet;

    private Worksheet $sheet;

    protected function setUp(): void
    {
        $this->spreadsheet = new Spreadsheet();
        $this->sheet = $this->spreadsheet->getActiveSheet();
        $this->sheet->setCellValue('J10', 'last');
    }

    protected function tearDown(): void
    {
        $this->spreadsheet->disconnectWorksheets();
        unset($this->spreadsheet, $this->sheet);
    }

    /** @param int[] $expected */
    #[DataProvider('providerInsertRows')]
    public function testInsertRows(array $expected, int $beforeRow): void
    {
        $pageSetup = $this->sheet->getPageSetup();
        $pageSetup->setRowsToRepeatAtTopByStartAndEnd(3, 5);
        $pageSetup->setColumnsToRepeatAtLeftByStartAndEnd('C', 'E');

        $this->sheet->insertNewRowBefore($beforeRow, 2);

        self::assertSame($expected, $pageSetup->getRowsToRepeatAtTop());
        self::assertSame(['C', 'E'], $pageSetup->getColumnsToRepeatAtLeft());
    }

    /** @return array<string, array{int[], int}> */
    public static function providerInsertRows(): array
    {
        return [
            'above the titles' => [[5, 7], 1],
            'before the first title row' => [[5, 7], 3],
            'inside the titles' => [[3, 7], 4],
            'below the titles' => [[3, 5], 6],
        ];
    }

    /** @param string[] $expected */
    #[DataProvider('providerInsertColumns')]
    public function testInsertColumns(array $expected, string $beforeColumn): void
    {
        $pageSetup = $this->sheet->getPageSetup();
        $pageSetup->setRowsToRepeatAtTopByStartAndEnd(3, 5);
        $pageSetup->setColumnsToRepeatAtLeftByStartAndEnd('C', 'E');

        $this->sheet->insertNewColumnBefore($beforeColumn, 2);

        self::assertSame($expected, $pageSetup->getColumnsToRepeatAtLeft());
        self::assertSame([3, 5], $pageSetup->getRowsToRepeatAtTop());
    }

    /** @return array<string, array{string[], string}> */
    public static function providerInsertColumns(): array
    {
        return [
            'left of the titles' => [['E', 'G'], 'A'],
            'before the first title column' => [['E', 'G'], 'C'],
            'inside the titles' => [['C', 'G'], 'D'],
            'right of the titles' => [['C', 'E'], 'F'],
        ];
    }

    /** @param int[] $expected */
    #[DataProvider('providerRemoveRows')]
    public function testRemoveRows(array $expected, int $row, int $numberOfRows): void
    {
        $pageSetup = $this->sheet->getPageSetup();
        $pageSetup->setRowsToRepeatAtTopByStartAndEnd(3, 5);
        $pageSetup->setColumnsToRepeatAtLeftByStartAndEnd('C', 'E');

        $this->sheet->removeRow($row, $numberOfRows);

        self::assertSame($expected, $pageSetup->getRowsToRepeatAtTop());
        self::assertSame(['C', 'E'], $pageSetup->getColumnsToRepeatAtLeft());
    }

    /** @return array<string, array{int[], int, int}> */
    public static function providerRemoveRows(): array
    {
        return [
            'above the titles' => [[1, 3], 1, 2],
            'overlapping the start' => [[2, 3], 2, 2],
            'inside the titles' => [[3, 4], 4, 1],
            'overlapping the end' => [[3, 4], 5, 2],
            'below the titles' => [[3, 5], 6, 2],
        ];
    }

    /** @param string[] $expected */
    #[DataProvider('providerRemoveColumns')]
    public function testRemoveColumns(array $expected, string $column, int $numberOfColumns): void
    {
        $pageSetup = $this->sheet->getPageSetup();
        $pageSetup->setRowsToRepeatAtTopByStartAndEnd(3, 5);
        $pageSetup->setColumnsToRepeatAtLeftByStartAndEnd('C', 'E');

        $this->sheet->removeColumn($column, $numberOfColumns);

        self::assertSame($expected, $pageSetup->getColumnsToRepeatAtLeft());
        self::assertSame([3, 5], $pageSetup->getRowsToRepeatAtTop());
    }

    /** @return array<string, array{string[], string, int}> */
    public static function providerRemoveColumns(): array
    {
        return [
            'left of the titles' => [['A', 'C'], 'A', 2],
            'overlapping the start' => [['B', 'C'], 'B', 2],
            'inside the titles' => [['C', 'D'], 'D', 1],
            'overlapping the end' => [['C', 'D'], 'E', 2],
            'right of the titles' => [['C', 'E'], 'F', 2],
        ];
    }

    #[DataProvider('providerRemoveAllTitles')]
    public function testRemoveAllTitleRows(int $first, int $count): void
    {
        $pageSetup = $this->sheet->getPageSetup();
        $pageSetup->setRowsToRepeatAtTopByStartAndEnd(3, 5);
        $pageSetup->setColumnsToRepeatAtLeftByStartAndEnd('C', 'E');

        $this->sheet->removeRow($first, $count);

        self::assertFalse($pageSetup->isRowsToRepeatAtTopSet());
        self::assertSame(['C', 'E'], $pageSetup->getColumnsToRepeatAtLeft());
    }

    #[DataProvider('providerRemoveAllTitles')]
    public function testRemoveAllTitleColumns(int $first, int $count): void
    {
        $pageSetup = $this->sheet->getPageSetup();
        $pageSetup->setRowsToRepeatAtTopByStartAndEnd(3, 5);
        $pageSetup->setColumnsToRepeatAtLeftByStartAndEnd('C', 'E');

        $this->sheet->removeColumnByIndex($first, $count);

        self::assertFalse($pageSetup->isColumnsToRepeatAtLeftSet());
        self::assertSame([3, 5], $pageSetup->getRowsToRepeatAtTop());
    }

    /** @return array<string, array{int, int}> */
    public static function providerRemoveAllTitles(): array
    {
        return [
            'exactly the titles' => [3, 3],
            'more than the titles' => [2, 5],
        ];
    }

    public function testTitlesNotSet(): void
    {
        $this->sheet->insertNewRowBefore(1, 2);
        $this->sheet->insertNewColumnBefore('A', 2);
        $this->sheet->removeRow(1);
        $this->sheet->removeColumn('A');

        $pageSetup = $this->sheet->getPageSetup();
        self::assertSame([0, 0], $pageSetup->getRowsToRepeatAtTop());
        self::assertSame(['', ''], $pageSetup->getColumnsToRepeatAtLeft());
    }
}
