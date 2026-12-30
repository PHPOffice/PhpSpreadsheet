<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetPhpBench;

use PhpBench\Attributes as Bench;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

#[Bench\BeforeMethods('setUp')]
#[Bench\Groups(['coordinate'])]
class CoordinateBench
{
    /** @var list<string> */
    private array $columns = [];

    public function setUp(): void
    {
        for ($index = 1; $index <= 16384; ++$index) {
            $this->columns[] = Coordinate::stringFromColumnIndex($index);
        }
    }

    public function benchColumnIndexFromString(): void
    {
        foreach ($this->columns as $column) {
            Coordinate::columnIndexFromString($column);
        }
    }

    public function benchGetColumnDimension(): void
    {
        $sheet = (new Spreadsheet())->getActiveSheet();
        foreach ($this->columns as $column) {
            $sheet->getColumnDimension($column);
        }
    }
}
