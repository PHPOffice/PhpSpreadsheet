<?php

namespace PhpOffice\PhpSpreadsheet\Worksheet;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

/**
 * Finds the merged range of a cell without checking every merged range of the worksheet.
 *
 * Each range is stored once, in the smallest block of 1, 8, 64, 512... rows that contains all its rows.
 * A cell can then only be in a range of the one block of each size that contains its row.
 *
 * @internal
 */
final class MergeRangeIndex
{
    /**
     * Number of bits to shift a row to get its block => block => position => [first column, first row, last column, last row, range].
     *
     * @var array<int, array<int, array<int, array{int, int, int, int, string}>>>
     */
    private array $blocks = [];

    private int $nextPosition = 0;

    /**
     * @param string[] $ranges
     */
    public function __construct(array $ranges)
    {
        foreach ($ranges as $range) {
            $this->add($range);
        }
    }

    public function add(string $range): void
    {
        [[$firstColumn, $firstRow], [$lastColumn, $lastRow]] = Coordinate::rangeBoundaries($range);
        $shift = self::blockShift($firstRow, $lastRow);
        $this->blocks[$shift][$firstRow >> $shift][$this->nextPosition] = [$firstColumn, $firstRow, $lastColumn, $lastRow, $range];
        ++$this->nextPosition;
    }

    public function remove(string $range): void
    {
        [[, $firstRow], [, $lastRow]] = Coordinate::rangeBoundaries($range);
        $shift = self::blockShift($firstRow, $lastRow);
        $block = $firstRow >> $shift;
        foreach ($this->blocks[$shift][$block] ?? [] as $position => $entry) {
            if ($entry[4] === $range) {
                unset($this->blocks[$shift][$block][$position]);

                break;
            }
        }
    }

    /**
     * The range that contains the cell, or the one that was added first if there is more than one.
     */
    public function find(int $column, int $row): false|string
    {
        $found = false;
        $foundPosition = $this->nextPosition;
        foreach ($this->blocks as $shift => $blocks) {
            foreach ($blocks[$row >> $shift] ?? [] as $position => [$firstColumn, $firstRow, $lastColumn, $lastRow, $range]) {
                if ($position >= $foundPosition) {
                    break;
                }
                if ($firstColumn <= $column && $column <= $lastColumn && $firstRow <= $row && $row <= $lastRow) {
                    $found = $range;
                    $foundPosition = $position;

                    break;
                }
            }
        }

        return $found;
    }

    private static function blockShift(int $firstRow, int $lastRow): int
    {
        $shift = 0;
        while (($firstRow >> $shift) !== ($lastRow >> $shift)) {
            $shift += 3;
        }

        return $shift;
    }
}
