<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetPhpBench;

use PhpBench\Attributes as Bench;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

/**
 * A list in which the first column is merged over the 4 rows of each group.
 */
#[Bench\BeforeMethods('setUp')]
#[Bench\AfterMethods('tearDown')]
#[Bench\ParamProviders('provideRows')]
#[Bench\Groups(['writer'])]
class MergedCellsBench
{
    private Spreadsheet $spreadsheet;

    private string $file;

    /**
     * @param array{rows: int} $params
     */
    public function setUp(array $params): void
    {
        $this->spreadsheet = SheetFactory::create($params['rows'], 8);
        $sheet = $this->spreadsheet->getActiveSheet();
        for ($row = 1; $row <= $params['rows']; $row += 4) {
            $sheet->mergeCells("A{$row}:A" . ($row + 3));
        }
        $this->file = SheetFactory::tempFile('ods');
    }

    public function tearDown(): void
    {
        if (is_file($this->file)) {
            unlink($this->file);
        }
    }

    /**
     * @return array<string, array{rows: int}>
     */
    public function provideRows(): array
    {
        return [
            '100 rows' => ['rows' => 100],
            '2000 rows' => ['rows' => 2000],
        ];
    }

    public function benchAutoSizeColumns(): void
    {
        $sheet = $this->spreadsheet->getActiveSheet();
        foreach (range('A', 'H') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }
        $sheet->calculateColumnWidths();
    }

    public function benchSaveOds(): void
    {
        IOFactory::createWriter($this->spreadsheet, 'Ods')->save($this->file);
    }
}
