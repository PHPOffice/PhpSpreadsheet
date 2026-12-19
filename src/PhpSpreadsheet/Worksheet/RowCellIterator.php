<?php

namespace PhpOffice\PhpSpreadsheet\Worksheet;

use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Exception as PhpSpreadsheetException;

/**
 * This iterator will return ?Cell when $onlyExistingCells is false (default)
 * and $ifNotExists is IF_NOT_EXISTS_RETURN_NULL (not default).
 * Otherwise, it will return Cell.
 *
 * @template TCell of ?Cell = Cell
 * @template TCreateNew of bool = true
 *
 * @extends CellIterator<string, TCell, TCreateNew>
 */
class RowCellIterator extends CellIterator
{
    /**
     * Current iterator position.
     */
    private int $currentColumnIndex;

    /**
     * Row index.
     */
    private readonly int $rowIndex;

    /**
     * Start position.
     */
    private int $startColumnIndex = 1;

    /**
     * End position.
     */
    private int $endColumnIndex = 1;

    /**
     * Create a new column iterator.
     *
     * @param Worksheet $worksheet The worksheet to iterate over
     * @param int $rowIndex The row that we want to iterate
     * @param string $startColumn The column address at which to start iterating
     * @param ?string $endColumn Optionally, the column address at which to stop iterating
     *
     * @phpstan-self-out (
     *     $ifNotExists is true
     *         ? self<Cell, true>
     *         : ($iterateOnlyExistingCells is true ? self<Cell, false> : self<Cell|null, false>)
     * )
     */
    public function __construct(Worksheet $worksheet, int $rowIndex = 1, string $startColumn = 'A', ?string $endColumn = null, bool $iterateOnlyExistingCells = false)
    {
        // Set subject and row index
        $this->worksheet = $worksheet;
        $this->cellCollection = $worksheet->getCellCollection();
        $this->rowIndex = $rowIndex;
        $this->resetEnd($endColumn);
        $this->resetStart($startColumn);
        $this->setIterateOnlyExistingCells($iterateOnlyExistingCells);
    }

    /**
     * (Re)Set the start column and the current column pointer.
     *
     * @param string $startColumn The column address at which to start iterating
     *
     * @phpstan-return self<TCell>
     */
    public function resetStart(string $startColumn = 'A'): self
    {
        $this->startColumnIndex = Coordinate::columnIndexFromString($startColumn);
        $this->adjustForExistingOnlyRange();
        $this->seek(Coordinate::stringFromColumnIndex($this->startColumnIndex));

        return $this;
    }

    /**
     * (Re)Set the end column.
     *
     * @param ?string $endColumn The column address at which to stop iterating
     *
     * @phpstan-return self<TCell>
     */
    public function resetEnd(?string $endColumn = null): self
    {
        if (!$endColumn) {
            $endColumn = $this->worksheet->getParent()?->getUseHighestDataColumn()
                ? $this->worksheet->getHighestDataColumn()
                : $this->worksheet->getHighestColumn();
        }
        $this->endColumnIndex = Coordinate::columnIndexFromString($endColumn);
        $this->adjustForExistingOnlyRange();

        return $this;
    }

    /**
     * Set the column pointer to the selected column.
     *
     * @param string $column The column address to set the current pointer at
     *
     * @phpstan-return self<TCell>
     */
    public function seek(string $column = 'A'): self
    {
        $columnId = Coordinate::columnIndexFromString($column);
        if ($this->onlyExistingCells && !($this->cellCollection->has($column . $this->rowIndex))) {
            throw new PhpSpreadsheetException('In "IterateOnlyExistingCells" mode and Cell does not exist');
        }
        if (($columnId < $this->startColumnIndex) || ($columnId > $this->endColumnIndex)) {
            throw new PhpSpreadsheetException("Column $column is out of range ({$this->startColumnIndex} - {$this->endColumnIndex})");
        }
        $this->currentColumnIndex = $columnId;

        return $this;
    }

    /**
     * Rewind the iterator to the starting column.
     */
    public function rewind(): void
    {
        $this->currentColumnIndex = $this->startColumnIndex;
    }

    /**
     * Return the current cell in this worksheet row.
     */
    public function current(): ?Cell
    {
        $cell = null;
        $cellAddress = Coordinate::stringFromColumnIndex($this->currentColumnIndex) . $this->rowIndex;
        if ($this->cellCollection->has($cellAddress)) {
            $cell = $this->cellCollection->get($cellAddress);
        } elseif ($this->ifNotExists === self::IF_NOT_EXISTS_CREATE_NEW) {
            $cell = $this->worksheet->createNewCell($cellAddress);
        }

        /** @var TCell $cell */
        return $cell;
    }

    /**
     * Return the current iterator key.
     */
    public function key(): string
    {
        return Coordinate::stringFromColumnIndex($this->currentColumnIndex);
    }

    /**
     * Set the iterator to its next value.
     */
    public function next(): void
    {
        do {
            ++$this->currentColumnIndex;
        } while (
            $this->onlyExistingCells
            && $this->currentColumnIndex <= $this->endColumnIndex
            && !$this->cellCollection->has(
                Coordinate::stringFromColumnIndex(
                    $this->currentColumnIndex
                ) . $this->rowIndex
            )
        );
    }

    /**
     * Set the iterator to its previous value.
     */
    public function prev(): void
    {
        do {
            --$this->currentColumnIndex;
        } while (
            $this->onlyExistingCells
            && $this->currentColumnIndex >= $this->startColumnIndex
            && !$this->cellCollection->has(
                Coordinate::stringFromColumnIndex(
                    $this->currentColumnIndex
                ) . $this->rowIndex
            )
        );
    }

    /**
     * Indicate if more columns exist in the worksheet range of columns that we're iterating.
     */
    public function valid(): bool
    {
        return $this->currentColumnIndex <= $this->endColumnIndex && $this->currentColumnIndex >= $this->startColumnIndex;
    }

    /**
     * Return the current iterator position.
     */
    public function getCurrentColumnIndex(): int
    {
        return $this->currentColumnIndex;
    }

    /**
     * Validate start/end values for "IterateOnlyExistingCells" mode, and adjust if necessary.
     */
    protected function adjustForExistingOnlyRange(): void
    {
        if ($this->onlyExistingCells) {
            while (
                $this->startColumnIndex <= $this->endColumnIndex
                && (
                    !$this->cellCollection->has(
                        Coordinate::stringFromColumnIndex(
                            $this->startColumnIndex
                        ) . $this->rowIndex
                    )
                )
            ) {
                ++$this->startColumnIndex;
            }
            while (
                $this->endColumnIndex >= $this->startColumnIndex
                && (
                    !$this->cellCollection->has(
                        Coordinate::stringFromColumnIndex(
                            $this->endColumnIndex
                        ) . $this->rowIndex
                    )
                )
            ) {
                --$this->endColumnIndex;
            }
        }
    }
}
