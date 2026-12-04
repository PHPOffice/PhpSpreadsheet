<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetPhpBench;

use PhpBench\Attributes as Bench;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Inserts rows one at a time into one worksheet of a workbook, with and without other worksheets
 * whose formulas refer to it.
 */
#[Bench\Groups(['insert'])]
class InsertRowsBench
{
    private const ROWS = 200;

    private const SMALL_ROWS = 20;

    private const LARGE_ROWS = 2000;

    private const COLS = 20;

    private const OTHER_SHEETS = 3;

    private const INSERTS = 25;

    private Spreadsheet $spreadsheet;

    private Worksheet $sheet;

    public function setUpOneSheet(): void
    {
        $this->build(0, false);
    }

    public function setUpOtherSheets(): void
    {
        $this->build(self::OTHER_SHEETS, false);
    }

    public function setUpOtherSheetsReferring(): void
    {
        $this->build(self::OTHER_SHEETS, true);
    }

    /**
     * The rows are inserted into a small worksheet, and the large one does not refer to it.
     */
    public function setUpSmallSheetBesideLargeSheet(): void
    {
        $this->spreadsheet = SheetFactory::create(self::LARGE_ROWS, self::COLS, true);
        $this->spreadsheet->getActiveSheet()->setTitle('Large');
        $this->sheet = $this->spreadsheet->createSheet()->setTitle('Data');
        $this->sheet->fromArray(SheetFactory::data(self::SMALL_ROWS, self::COLS));
    }

    #[Bench\BeforeMethods('setUpOneSheet')]
    public function benchOneSheet(): void
    {
        $this->insertRows(self::ROWS);
    }

    #[Bench\BeforeMethods('setUpOtherSheets')]
    public function benchOtherSheetsNotReferring(): void
    {
        $this->insertRows(self::ROWS);
    }

    #[Bench\BeforeMethods('setUpOtherSheetsReferring')]
    public function benchOtherSheetsReferring(): void
    {
        $this->insertRows(self::ROWS);
    }

    #[Bench\BeforeMethods('setUpSmallSheetBesideLargeSheet')]
    public function benchSmallSheetBesideLargeSheet(): void
    {
        $this->insertRows(self::SMALL_ROWS);
    }

    private function build(int $otherSheets, bool $referToData): void
    {
        $this->spreadsheet = SheetFactory::create(self::ROWS, self::COLS, true);
        $this->sheet = $this->spreadsheet->getActiveSheet()->setTitle('Data');
        $data = SheetFactory::data(self::ROWS, self::COLS);
        $formulaColumn = self::COLS + 1;
        for ($i = 1; $i <= $otherSheets; ++$i) {
            $other = $this->spreadsheet->createSheet()->setTitle("Other{$i}");
            $other->fromArray($data);
            for ($row = 1; $row <= self::ROWS; ++$row) {
                $formula = $referToData ? "=Data!A{$row}+B{$row}*2" : "=A{$row}+B{$row}*2";
                $other->getCell([$formulaColumn, $row])->setValue($formula);
            }
        }
    }

    private function insertRows(int $rows): void
    {
        $before = intdiv($rows, 2);
        for ($i = 0; $i < self::INSERTS; ++$i) {
            $this->sheet->insertNewRowBefore($before);
        }
    }
}
