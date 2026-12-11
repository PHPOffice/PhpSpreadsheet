<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetPhpBench;

use PhpBench\Attributes as Bench;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Table;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;

/**
 * Loads a workbook with many small tables on one sheet.
 */
#[Bench\BeforeClassMethods('createFixtures')]
#[Bench\Groups(['reader'])]
class XlsxTablesReaderBench
{
    private const TABLE_COUNTS = [50, 300];

    private const ROWS_PER_TABLE = 4;

    public static function createFixtures(): void
    {
        foreach (self::TABLE_COUNTS as $tables) {
            $file = self::fixture($tables);
            if (is_file($file)) {
                continue;
            }
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            for ($t = 1; $t <= $tables; ++$t) {
                $firstRow = ($t - 1) * (self::ROWS_PER_TABLE + 1) + 1;
                $lastRow = $firstRow + self::ROWS_PER_TABLE - 1;
                $rows = [["Item {$t}", "Quantity {$t}", "Price {$t}"]];
                for ($row = 1; $row < self::ROWS_PER_TABLE; ++$row) {
                    $rows[] = ["Item {$t}-{$row}", $row * $t, $row * 1.25];
                }
                $sheet->fromArray($rows, null, "A{$firstRow}");
                $sheet->addTable(new Table("A{$firstRow}:C{$lastRow}", "Table{$t}"));
            }
            (new XlsxWriter($spreadsheet))->save($file);
            $spreadsheet->disconnectWorksheets();
        }
    }

    private static function fixture(int $tables): string
    {
        return sprintf('%s/xlsx-tables-%d.xlsx', SheetFactory::fixtureDirectory(), $tables);
    }

    /**
     * @return array<string, array{tables: int}>
     */
    public function provideTableCounts(): array
    {
        $sets = [];
        foreach (self::TABLE_COUNTS as $tables) {
            $sets["{$tables} tables"] = ['tables' => $tables];
        }

        return $sets;
    }

    /**
     * @param array{tables: int} $params
     */
    #[Bench\ParamProviders('provideTableCounts')]
    public function benchLoad(array $params): void
    {
        (new Xlsx())->load(self::fixture($params['tables']))->disconnectWorksheets();
    }
}
