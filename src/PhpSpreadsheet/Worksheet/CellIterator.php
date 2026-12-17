<?php

namespace PhpOffice\PhpSpreadsheet\Worksheet;

use Iterator as NativeIterator;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Collection\Cells;

/**
 * This iterator will return ?Cell when $onlyExistingCells is false (default)
 * and $ifNotExists is IF_NOT_EXISTS_RETURN_NULL (not default).
 * Otherwise, it will return Cell.
 *
 * @template TKey of int|string
 * @template TCell of ?Cell
 * @template TCreateNew of bool = true
 *
 * @implements NativeIterator<TKey, TCell>
 */
abstract class CellIterator implements NativeIterator
{
    public const TREAT_NULL_VALUE_AS_EMPTY_CELL = 1;

    public const TREAT_EMPTY_STRING_AS_EMPTY_CELL = 2;

    public const IF_NOT_EXISTS_RETURN_NULL = false;

    public const IF_NOT_EXISTS_CREATE_NEW = true;

    /**
     * Worksheet to iterate.
     */
    protected Worksheet $worksheet;

    /**
     * Cell Collection to iterate.
     */
    protected Cells $cellCollection;

    /**
     * Iterate only existing cells.
     */
    protected bool $onlyExistingCells = false;

    /**
     * If iterating all cells, and a cell doesn't exist, identifies whether a new cell should be created,
     *    or if the iterator should return a null value.
     */
    protected bool $ifNotExists = self::IF_NOT_EXISTS_CREATE_NEW;

    /**
     * Destructor.
     */
    public function __destruct()
    {
        unset($this->worksheet, $this->cellCollection); //* @phpstan-ignore unset.possiblyHookedProperty (we don't use hooks), unset.possiblyHookedProperty (ditto)
    }

    public function getIfNotExists(): bool
    {
        return $this->ifNotExists;
    }

    /**
     * Set what to do if a cell does not exist.
     *
     * @phpstan-self-out (
     *     $ifNotExists is self::IF_NOT_EXISTS_CREATE_NEW
     *         ? static<TKey, Cell, true>
     *         : static<TKey, Cell|null, false>
     * )
     */
    public function setIfNotExists(bool $ifNotExists = self::IF_NOT_EXISTS_CREATE_NEW): void
    {
        $this->ifNotExists = $ifNotExists;
    }

    /**
     * Get loop only existing cells.
     */
    public function getIterateOnlyExistingCells(): bool
    {
        return $this->onlyExistingCells;
    }

    /**
     * Validate start/end values for 'IterateOnlyExistingCells' mode, and adjust if necessary.
     */
    abstract protected function adjustForExistingOnlyRange(): void;

    /**
     * Set the iterator to loop only existing cells.
     *
     * @phpstan-self-out (
     *     $value is true
     *         ? static<TKey, Cell, TCreateNew>
     *         : (TCreateNew is true ? static<TKey, Cell, true> : static<TKey, Cell|null, false>)
     * )
     */
    public function setIterateOnlyExistingCells(bool $value): void
    {
        $this->onlyExistingCells = (bool) $value;

        $this->adjustForExistingOnlyRange();
    }

    /**
     * Return the current cell.
     *
     * @return TCell
     */
    abstract public function current(): ?Cell;
}
