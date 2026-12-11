<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetBenchmarks;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

/**
 * Styles ranges over a 4000 x 32 sheet of mixed data with gaps.
 * Run on two branches and compare the reported time and memory:
 *
 *   vendor/bin/phpunit --group benchmark --filter RangeStyleBenchmarkTest
 */
#[Group('benchmark')]
class RangeStyleBenchmarkTest extends TestCase
{
    private const ROWS = 4000;

    private const COLUMNS = 32;

    private const GAP_EVERY = 7;

    private ?Spreadsheet $spreadsheet = null;

    protected function tearDown(): void
    {
        $this->spreadsheet?->disconnectWorksheets();
        $this->spreadsheet = null;
    }

    public function testStylingRanges(): void
    {
        $this->spreadsheet = new Spreadsheet();
        $sheet = $this->spreadsheet->getActiveSheet();
        $dataCells = $this->fillSheet($sheet);
        $lastColumn = Coordinate::stringFromColumnIndex(self::COLUMNS);
        $table = 'A1:' . $lastColumn . self::ROWS;

        gc_collect_cycles();
        $memoryBefore = memory_get_usage();
        $start = hrtime(true);
        $this->styleTable($sheet, $lastColumn);
        $elapsedMs = (hrtime(true) - $start) / 1_000_000;
        $memoryMb = (memory_get_usage() - $memoryBefore) / 1024 / 1024;
        $tableCells = count($sheet->getCoordinates(false));

        $outside = 'AG1:BL' . self::ROWS;
        $sheet->getStyle($outside)->getFont()->setBold(false);
        $cellsAfterNoOp = count($sheet->getCoordinates(false));

        fwrite(STDERR, sprintf(
            "\n=== Range style benchmark (%d x %d, %d data cells) ===\n  PHP %s\n  time   %.0f ms\n  memory %.1f MB\n  cells  %d after styling %s, %d after a no-op style on %s\n\n",
            self::ROWS,
            self::COLUMNS,
            $dataCells,
            PHP_VERSION,
            $elapsedMs,
            $memoryMb,
            $tableCells,
            $table,
            $cellsAfterNoOp,
            $outside
        ));

        self::assertSame(self::ROWS * self::COLUMNS, $tableCells);
        self::assertSame($tableCells, $cellsAfterNoOp);
        self::assertTrue($sheet->getStyle('A1')->getFont()->getBold());
        self::assertSame('FFDDEBF7', $sheet->getStyle('B4')->getFill()->getStartColor()->getARGB());
        self::assertSame(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1, $sheet->getStyle('B3')->getNumberFormat()->getFormatCode());
        self::assertSame(Border::BORDER_THIN, $sheet->getStyle('Q2000')->getBorders()->getBottom()->getBorderStyle());
    }

    private function fillSheet(Worksheet $sheet): int
    {
        $dataCells = 0;
        for ($row = 1; $row <= self::ROWS; ++$row) {
            for ($column = 1; $column <= self::COLUMNS; ++$column) {
                if (($row + $column) % self::GAP_EVERY === 0) {
                    continue;
                }
                $sheet->setCellValue([$column, $row], $this->fixture($row, $column));
                ++$dataCells;
            }
        }

        return $dataCells;
    }

    private function fixture(int $row, int $column): string|int|float|bool
    {
        if ($row === 1) {
            return "Heading {$column}";
        }

        return match ($column % 6) {
            0 => "Text {$row}-{$column}",
            1 => $row * $column,
            2 => $row / ($column + 1),
            3 => 45000 + $row,
            4 => $row % 2 === 0,
            default => '=' . Coordinate::stringFromColumnIndex($column - 1) . $row . '*2',
        };
    }

    private function styleTable(Worksheet $sheet, string $lastColumn): void
    {
        $lastRow = self::ROWS;
        $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray([
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF1F4E78']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        for ($row = 2; $row <= $lastRow; $row += 2) {
            $sheet->getStyle("A{$row}:{$lastColumn}{$row}")->getFill()
                ->setFillType(Fill::FILL_SOLID)->getStartColor()->setARGB('FFDDEBF7');
        }
        for ($column = 2; $column <= self::COLUMNS; $column += 6) {
            $letter = Coordinate::stringFromColumnIndex($column);
            $sheet->getStyle("{$letter}2:{$letter}{$lastRow}")->getNumberFormat()
                ->setFormatCode(NumberFormat::FORMAT_NUMBER_COMMA_SEPARATED1);
        }
        $sheet->getStyle("A1:{$lastColumn}{$lastRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("A2:{$lastColumn}{$lastRow}")->getAlignment()
            ->setVertical(Alignment::VERTICAL_TOP);
    }
}
