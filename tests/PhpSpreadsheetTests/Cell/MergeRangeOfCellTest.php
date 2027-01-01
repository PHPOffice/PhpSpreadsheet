<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Cell;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MergeRangeOfCellTest extends TestCase
{
    private Spreadsheet $spreadsheet;

    private Worksheet $sheet;

    protected function setUp(): void
    {
        $this->spreadsheet = new Spreadsheet();
        $this->sheet = $this->spreadsheet->getActiveSheet();
    }

    protected function tearDown(): void
    {
        $this->spreadsheet->disconnectWorksheets();
    }

    #[DataProvider('providerCells')]
    public function testMergeRangeOfCell(string $coordinate, false|string $expected, bool $isValueCell): void
    {
        $this->sheet->setMergeCells(['A1:C1', 'B7:B10', 'D3:E600', 'G1:H1048576', 'A8:A9', 'J9:J2', '12:13']);

        $cell = $this->sheet->getCell($coordinate);

        self::assertSame($expected, $cell->getMergeRange());
        self::assertSame($expected !== false, $cell->isInMergeRange());
        self::assertSame($isValueCell, $cell->isMergeRangeValueCell());
    }

    /** @return array<string, array{string, false|string, bool}> */
    public static function providerCells(): array
    {
        return [
            'first cell of a row' => ['A1', 'A1:C1', true],
            'last cell of a row' => ['C1', 'A1:C1', false],
            'right of a range' => ['D1', false, false],
            'below a range' => ['A2', false, false],
            'above a range' => ['B6', false, false],
            'first cell of a column' => ['B7', 'B7:B10', true],
            'last cell of a column' => ['B10', 'B7:B10', false],
            'below a column' => ['B11', false, false],
            'beside another range' => ['A9', 'A8:A9', false],
            'middle of a high range' => ['E512', 'D3:E600', false],
            'below a high range' => ['E601', false, false],
            'first cell of whole columns' => ['G1', 'G1:H1048576', true],
            'last row of whole columns' => ['H1048576', 'G1:H1048576', false],
            'range with its ends swapped' => ['J5', false, false],
            'whole rows' => ['Z13', '12:13', false],
        ];
    }

    public function testNoMergedCells(): void
    {
        self::assertFalse($this->sheet->getCell('A1')->getMergeRange());
    }

    public function testOverlappingRangesReturnTheFirstOne(): void
    {
        $this->sheet->setMergeCells(['B1:B100', 'A2:C2', 'A1:C50', 'B2:B2']);

        self::assertSame('B1:B100', $this->sheet->getCell('B2')->getMergeRange());
        self::assertSame('A2:C2', $this->sheet->getCell('A2')->getMergeRange());
        self::assertSame('A1:C50', $this->sheet->getCell('A1')->getMergeRange());
        self::assertSame('B1:B100', $this->sheet->getCell('B60')->getMergeRange());
    }

    public function testUnmergeUncoversTheNextRange(): void
    {
        $sheet = $this->sheet;
        $sheet->mergeCells('A1:B2');
        self::assertSame('A1:B2', $sheet->getCell('B2')->getMergeRange());
        $sheet->mergeCells('B2:C9');
        $sheet->mergeCells('A1:B2');
        self::assertSame('A1:B2', $sheet->getCell('B2')->getMergeRange());

        $sheet->unmergeCells('A1:B2');
        self::assertSame('B2:C9', $sheet->getCell('B2')->getMergeRange());
        self::assertFalse($sheet->getCell('A1')->getMergeRange());

        $sheet->mergeCells('A1:B2');
        self::assertSame('B2:C9', $sheet->getCell('B2')->getMergeRange());
        self::assertSame('A1:B2', $sheet->getCell('A1')->getMergeRange());
    }

    public function testFollowsChangesOfTheMergedCells(): void
    {
        $sheet = $this->sheet;
        $sheet->fromArray(array_fill(0, 12, [1, 2, 3, 4]));
        self::assertFalse($sheet->getCell('B5')->getMergeRange());

        $sheet->mergeCells('B5:C6');
        self::assertSame('B5:C6', $sheet->getCell('C6')->getMergeRange());

        $sheet->insertNewRowBefore(2, 3);
        self::assertSame('B8:C9', $sheet->getCell('C9')->getMergeRange());
        self::assertFalse($sheet->getCell('B5')->getMergeRange());

        $sheet->insertNewColumnBefore('A');
        self::assertSame('C8:D9', $sheet->getCell('C8')->getMergeRange());

        $copy = clone $sheet;
        $copy->setTitle('Copy');
        $this->spreadsheet->addSheet($copy);

        $sheet->unmergeCells('C8:D9');
        self::assertFalse($sheet->getCell('C8')->getMergeRange());
        self::assertSame('C8:D9', $copy->getCell('C8')->getMergeRange());

        $copy->removeRow(9);
        self::assertSame('C8:D9', $sheet->mergeCells('C8:D9')->getCell('D9')->getMergeRange());
        self::assertSame($copy->getMergeCells() !== [], $copy->getCell('C8')->isInMergeRange());
        self::assertFalse($copy->getCell('D9')->getMergeRange());

        $sheet->removeRow(8, 2);
        self::assertFalse($sheet->getCell('C8')->getMergeRange());

        $sheet->setMergeCells(['C8:D8' => 'C8:D8']);
        self::assertSame('C8:D8', $sheet->getCell('C8')->getMergeRange());
        $sheet->removeColumn('C', 2);
        self::assertFalse($sheet->getCell('C8')->getMergeRange());
    }
}
