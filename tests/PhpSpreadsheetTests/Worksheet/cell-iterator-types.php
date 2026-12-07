<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Worksheet\data;

use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Worksheet\CellIterator;
use PhpOffice\PhpSpreadsheet\Worksheet\Column;
use PhpOffice\PhpSpreadsheet\Worksheet\ColumnCellIterator;
use PhpOffice\PhpSpreadsheet\Worksheet\Row;
use PhpOffice\PhpSpreadsheet\Worksheet\RowCellIterator;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

use function PHPStan\Testing\assertType;

function testRowCellIterator(Worksheet $sheet, Row $row): void
{
    // 1. Default construction (IF_NOT_EXISTS_CREATE_NEW = true) -> always Cell
    $iter = new RowCellIterator($sheet);
    assertType(RowCellIterator::class . '<' . Cell::class . ', true>', $iter);
    foreach ($iter as $key => $cell) {
        assertType('string', $key);
        assertType(Cell::class, $cell);
    }

    // 2. Via Row::getCellIterator() -> always Cell by default
    $rowIter = $row->getCellIterator();
    assertType(RowCellIterator::class . '<' . Cell::class . ', true>', $rowIter);
    foreach ($rowIter as $cell) {
        assertType(Cell::class, $cell);
    }

    // 3. Switching to IF_NOT_EXISTS_RETURN_NULL when iterateOnlyExistingCells is false -> Cell|null
    $rowIter->setIfNotExists(CellIterator::IF_NOT_EXISTS_RETURN_NULL);
    assertType(RowCellIterator::class . '<' . Cell::class . '|null, false>', $rowIter);
    foreach ($rowIter as $cell) {
        assertType(Cell::class . '|null', $cell);
    }

    // 4. Enabling iterateOnlyExistingCells(true) while IF_NOT_EXISTS_RETURN_NULL is active -> narrows back to Cell
    $rowIter->setIterateOnlyExistingCells(true);
    assertType(RowCellIterator::class . '<' . Cell::class . ', false>', $rowIter);
    foreach ($rowIter as $cell) {
        assertType(Cell::class, $cell);
    }

    // 5. Disabling iterateOnlyExistingCells(false) while IF_NOT_EXISTS_RETURN_NULL is still active -> returns to Cell|null
    $rowIter->setIterateOnlyExistingCells(false);
    assertType(RowCellIterator::class . '<' . Cell::class . '|null, false>', $rowIter);
    foreach ($rowIter as $cell) {
        assertType(Cell::class . '|null', $cell);
    }
}

function testColumnCellIterator(Worksheet $sheet, Column $column): void
{
    // 1. Default construction -> always Cell
    $iter = new ColumnCellIterator($sheet);
    assertType(ColumnCellIterator::class . '<' . Cell::class . ', true>', $iter);
    foreach ($iter as $key => $cell) {
        assertType('int', $key);
        assertType(Cell::class, $cell);
    }

    // 2. Via Column::getCellIterator() -> always Cell by default
    $colIter = $column->getCellIterator();
    assertType(ColumnCellIterator::class . '<' . Cell::class . ', true>', $colIter);
    foreach ($colIter as $cell) {
        assertType(Cell::class, $cell);
    }

    // 3. Switching to IF_NOT_EXISTS_RETURN_NULL -> Cell|null
    $colIter->setIfNotExists(CellIterator::IF_NOT_EXISTS_RETURN_NULL);
    foreach ($colIter as $cell) {
        assertType(Cell::class . '|null', $cell);
    }

    // 4. Enabling iterateOnlyExistingCells(true) -> narrows back to Cell
    $colIter->setIterateOnlyExistingCells(true);
    foreach ($colIter as $cell) {
        assertType(Cell::class, $cell);
    }
}
