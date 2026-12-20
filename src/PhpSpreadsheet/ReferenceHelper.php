<?php

namespace PhpOffice\PhpSpreadsheet;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;
use PhpOffice\PhpSpreadsheet\Cell\AddressRange;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Chart\BoxWhisker;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use PhpOffice\PhpSpreadsheet\Shared\StringHelper;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Worksheet\AutoFilter;
use PhpOffice\PhpSpreadsheet\Worksheet\Table;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReferenceHelper
{
    /**    Regular Expressions      */
    private const UNQUOTED_SHEETNAME_CHARACTER = "[^\\s,!'&%^\\/\\*+<>=:({?\\[\\]\\\\-]";
    private const SHEETNAME = '(?<!' . self::UNQUOTED_SHEETNAME_CHARACTER . ")(?<![\\[\\]'])(?:(?:\\[[^\\[\\]]++\\])?"
        . self::UNQUOTED_SHEETNAME_CHARACTER . "++|'(?:[^']++|'')*+')";
    private const SHEETNAME_PART = '((' . self::SHEETNAME . ')!)';
    private const REFERENCE_BEGIN = '(?<![A-Za-z0-9_.$?\\\])(?<![^\x00-\x7F])';
    private const REFERENCE_END = '(?![\w.?$!\'\\\]|[^\x00-\x7F])';
    private const CELL = '\$?[a-z]{1,3}\$?\d+';
    private const ROW = '\$?\d+';
    private const COLUMN = '\$?[a-z]{1,3}';
    private const QUALIFIED_REFERENCE = self::SHEETNAME_PART . '?' . self::REFERENCE_BEGIN;
    const REFHELPER_REGEXP_CELLREF = self::QUALIFIED_REFERENCE . '(' . self::CELL . ')' . self::REFERENCE_END;
    const REFHELPER_REGEXP_CELLRANGE = self::QUALIFIED_REFERENCE . '(' . self::CELL . '):(' . self::CELL . ')' . self::REFERENCE_END;
    const REFHELPER_REGEXP_ROWRANGE = self::QUALIFIED_REFERENCE . '(' . self::ROW . '):(' . self::ROW . ')' . self::REFERENCE_END;
    const REFHELPER_REGEXP_COLRANGE = self::QUALIFIED_REFERENCE . '(' . self::COLUMN . '):(' . self::COLUMN . ')' . self::REFERENCE_END;

    /**
     * Instance of this class.
     */
    private static ?ReferenceHelper $instance = null;

    private ?CellReferenceHelper $cellReferenceHelper = null;

    /**
     * Get an instance of this class.
     */
    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    /**
     * Create a new ReferenceHelper.
     */
    protected function __construct()
    {
    }

    /**
     * Compare two column addresses
     * Intended for use as a Callback function for sorting column addresses by column.
     *
     * @param string $a First column to test (e.g. 'AA')
     * @param string $b Second column to test (e.g. 'Z')
     */
    public static function columnSort(string $a, string $b): int
    {
        return strcasecmp(strlen($a) . $a, strlen($b) . $b);
    }

    /**
     * Compare two column addresses
     * Intended for use as a Callback function for reverse sorting column addresses by column.
     *
     * @param string $a First column to test (e.g. 'AA')
     * @param string $b Second column to test (e.g. 'Z')
     */
    public static function columnReverseSort(string $a, string $b): int
    {
        return -strcasecmp(strlen($a) . $a, strlen($b) . $b);
    }

    /**
     * Compare two cell addresses
     * Intended for use as a Callback function for sorting cell addresses by column and row.
     *
     * @param string $a First cell to test (e.g. 'AA1')
     * @param string $b Second cell to test (e.g. 'Z1')
     */
    public static function cellSort(string $a, string $b): int
    {
        sscanf($a, '%[A-Z]%d', $ac, $ar);
        /** @var int $ar */
        /** @var string $ac */
        sscanf($b, '%[A-Z]%d', $bc, $br);
        /** @var int $br */
        /** @var string $bc */
        if ($ar === $br) {
            return strcasecmp(strlen($ac) . $ac, strlen($bc) . $bc);
        }

        return ($ar < $br) ? -1 : 1;
    }

    /**
     * Compare two cell addresses
     * Intended for use as a Callback function for sorting cell addresses by column and row.
     *
     * @param string $a First cell to test (e.g. 'AA1')
     * @param string $b Second cell to test (e.g. 'Z1')
     */
    public static function cellReverseSort(string $a, string $b): int
    {
        sscanf($a, '%[A-Z]%d', $ac, $ar);
        /** @var int $ar */
        /** @var string $ac */
        sscanf($b, '%[A-Z]%d', $bc, $br);
        /** @var int $br */
        /** @var string $bc */
        if ($ar === $br) {
            return -strcasecmp(strlen($ac) . $ac, strlen($bc) . $bc);
        }

        return ($ar < $br) ? 1 : -1;
    }

    /**
     * Update page breaks when inserting/deleting rows/columns.
     *
     * @param Worksheet $worksheet The worksheet that we're editing
     * @param int $numberOfColumns Number of columns to insert/delete (negative values indicate deletion)
     * @param int $numberOfRows Number of rows to insert/delete (negative values indicate deletion)
     */
    protected function adjustPageBreaks(Worksheet $worksheet, int $numberOfColumns, int $numberOfRows): void
    {
        $aBreaks = $worksheet->getBreaks();
        ($numberOfColumns > 0 || $numberOfRows > 0)
            ? uksort($aBreaks, [self::class, 'cellReverseSort'])
            : uksort($aBreaks, [self::class, 'cellSort']);

        foreach ($aBreaks as $cellAddress => $value) {
            /** @var CellReferenceHelper */
            $cellReferenceHelper = $this->cellReferenceHelper;
            if ($cellReferenceHelper->cellAddressInDeleteRange($cellAddress) === true) {
                //    If we're deleting, then clear any defined breaks that are within the range
                //        of rows/columns that we're deleting
                $worksheet->setBreak($cellAddress, Worksheet::BREAK_NONE);
            } else {
                //    Otherwise update any affected breaks by inserting a new break at the appropriate point
                //        and removing the old affected break
                $newReference = $this->updateCellReference($cellAddress);
                if ($cellAddress !== $newReference) {
                    $worksheet->setBreak($newReference, $value)
                        ->setBreak($cellAddress, Worksheet::BREAK_NONE);
                }
            }
        }
    }

    /**
     * Update cell comments when inserting/deleting rows/columns.
     *
     * @param Worksheet $worksheet The worksheet that we're editing
     */
    protected function adjustComments(Worksheet $worksheet): void
    {
        $aComments = $worksheet->getComments();
        $aNewComments = []; // the new array of all comments

        foreach ($aComments as $cellAddress => &$value) {
            // Any comments inside a deleted range will be ignored
            /** @var CellReferenceHelper */
            $cellReferenceHelper = $this->cellReferenceHelper;
            if ($cellReferenceHelper->cellAddressInDeleteRange($cellAddress) === false) {
                // Otherwise build a new array of comments indexed by the adjusted cell reference
                $newReference = $this->updateCellReference($cellAddress);
                $aNewComments[$newReference] = $value;
            }
        }
        //    Replace the comments array with the new set of comments
        $worksheet->setComments($aNewComments);
    }

    /**
     * Update hyperlinks when inserting/deleting rows/columns.
     *
     * @param Worksheet $worksheet The worksheet that we're editing
     * @param int $numberOfColumns Number of columns to insert/delete (negative values indicate deletion)
     * @param int $numberOfRows Number of rows to insert/delete (negative values indicate deletion)
     */
    protected function adjustHyperlinks(Worksheet $worksheet, int $numberOfColumns, int $numberOfRows): void
    {
        $aHyperlinkCollection = $worksheet->getHyperlinkCollection();
        ($numberOfColumns > 0 || $numberOfRows > 0)
            ? uksort($aHyperlinkCollection, [self::class, 'cellReverseSort'])
            : uksort($aHyperlinkCollection, [self::class, 'cellSort']);

        foreach ($aHyperlinkCollection as $cellAddress => $value) {
            $newReference = $this->updateCellReference($cellAddress);
            /** @var CellReferenceHelper */
            $cellReferenceHelper = $this->cellReferenceHelper;
            if ($cellReferenceHelper->cellAddressInDeleteRange($cellAddress) === true) {
                $worksheet->setHyperlink($cellAddress, null);
            } elseif ($cellAddress !== $newReference) {
                $worksheet->setHyperlink($cellAddress, null);
                if ($newReference) {
                    $worksheet->setHyperlink($newReference, $value);
                }
            }
        }
    }

    /**
     * Update conditional formatting styles when inserting/deleting rows/columns.
     *
     * @param Worksheet $worksheet The worksheet that we're editing
     * @param int $numberOfColumns Number of columns to insert/delete (negative values indicate deletion)
     * @param int $numberOfRows Number of rows to insert/delete (negative values indicate deletion)
     */
    protected function adjustConditionalFormatting(Worksheet $worksheet, int $numberOfColumns, int $numberOfRows): void
    {
        $aStyles = $worksheet->getConditionalStylesCollection();
        ($numberOfColumns > 0 || $numberOfRows > 0)
            ? uksort($aStyles, [self::class, 'cellReverseSort'])
            : uksort($aStyles, [self::class, 'cellSort']);

        foreach ($aStyles as $cellAddress => $cfRules) {
            $worksheet->removeConditionalStyles($cellAddress);
            $newReference = $this->updateCellReference($cellAddress);

            foreach ($cfRules as &$cfRule) {
                /** @var Conditional $cfRule */
                $conditions = $cfRule->getConditions();
                foreach ($conditions as &$condition) {
                    if (is_string($condition)) {
                        /** @var CellReferenceHelper */
                        $cellReferenceHelper = $this->cellReferenceHelper;
                        $condition = $this->updateFormulaReferences(
                            $condition,
                            $cellReferenceHelper->beforeCellAddress(),
                            $numberOfColumns,
                            $numberOfRows,
                            $worksheet->getTitle(),
                            true
                        );
                    }
                }
                $cfRule->setConditions($conditions);
            }
            $worksheet->setConditionalStyles($newReference, $cfRules);
        }
    }

    /**
     * Update data validations when inserting/deleting rows/columns.
     *
     * @param Worksheet $worksheet The worksheet that we're editing
     * @param int $numberOfColumns Number of columns to insert/delete (negative values indicate deletion)
     * @param int $numberOfRows Number of rows to insert/delete (negative values indicate deletion)
     */
    protected function adjustDataValidations(Worksheet $worksheet, int $numberOfColumns, int $numberOfRows, string $beforeCellAddress): void
    {
        $aDataValidationCollection = $worksheet->getDataValidationCollection();
        ($numberOfColumns > 0 || $numberOfRows > 0)
            ? uksort($aDataValidationCollection, [self::class, 'cellReverseSort'])
            : uksort($aDataValidationCollection, [self::class, 'cellSort']);
        $remove = $numberOfColumns < 0 || $numberOfRows < 0;

        foreach ($aDataValidationCollection as $cellAddress => $dataValidation) {
            $formula = $dataValidation->getFormula1();
            if ($formula !== '') {
                $dataValidation->setFormula1(
                    $this->updateFormulaReferences(
                        $formula,
                        $beforeCellAddress,
                        $numberOfColumns,
                        $numberOfRows,
                        $worksheet->getTitle(),
                        true
                    )
                );
            }
            $formula = $dataValidation->getFormula2();
            if ($formula !== '') {
                $dataValidation->setFormula2(
                    $this->updateFormulaReferences(
                        $formula,
                        $beforeCellAddress,
                        $numberOfColumns,
                        $numberOfRows,
                        $worksheet->getTitle(),
                        true
                    )
                );
            }
            $newReferences = [];
            foreach (explode(' ', $cellAddress) as $addressPart) {
                $newReference = $remove
                    ? $this->updateDataValidationReferenceForRemove($addressPart)
                    : $this->updateCellReference($addressPart);
                if ($newReference !== '') {
                    $newReferences[] = $newReference;
                }
            }
            $newReference = implode(' ', $newReferences);
            if ($cellAddress !== $newReference) {
                $worksheet->setDataValidation($cellAddress, null);
                if ($newReference !== '') {
                    $worksheet->setDataValidation($newReference, $dataValidation);
                }
            }
        }
    }

    /**
     * Update a data validation cell or range when removing rows/columns.
     * Removed rows/columns are taken out of the range,
     * and an empty string is returned when nothing of the range is left.
     */
    private function updateDataValidationReferenceForRemove(string $reference): string
    {
        /** @var CellReferenceHelper */
        $cellReferenceHelper = $this->cellReferenceHelper;
        if (!Coordinate::coordinateIsRange($reference)) {
            return $cellReferenceHelper->cellAddressInDeleteRange($reference)
                ? ''
                : $cellReferenceHelper->updateCellReference($reference);
        }

        [$rangeStart] = Coordinate::splitRange($reference)[0];
        [[$startColumn, $startRow], [$endColumn, $endRow]] = Coordinate::rangeBoundaries($reference);
        $startColumn = $cellReferenceHelper->computeNewColumnIndex($startColumn, true);
        $endColumn = $cellReferenceHelper->computeNewColumnIndex($endColumn, false);
        $startRow = $cellReferenceHelper->computeNewRowIndex($startRow, true);
        $endRow = $cellReferenceHelper->computeNewRowIndex($endRow, false);

        if (ctype_digit($rangeStart)) {
            // Whole row(s), e.g. 2:3
            return ($endRow < $startRow) ? '' : "$startRow:$endRow";
        }
        if ($endColumn < $startColumn) {
            return '';
        }
        $startColumnString = Coordinate::stringFromColumnIndex($startColumn);
        $endColumnString = Coordinate::stringFromColumnIndex($endColumn);
        if (ctype_alpha($rangeStart)) {
            // Whole column(s), e.g. B:C
            return "$startColumnString:$endColumnString";
        }
        if ($endRow < $startRow) {
            return '';
        }

        return "$startColumnString$startRow:$endColumnString$endRow";
    }

    /**
     * Update merged cells when inserting/deleting rows/columns.
     *
     * @param Worksheet $worksheet The worksheet that we're editing
     */
    protected function adjustMergeCells(Worksheet $worksheet): void
    {
        $aMergeCells = $worksheet->getMergeCells();
        $aNewMergeCells = []; // the new array of all merge cells
        foreach ($aMergeCells as $cellAddress => &$value) {
            $newReference = $this->updateCellReference($cellAddress);
            if ($newReference) {
                $aNewMergeCells[$newReference] = $newReference;
            }
        }
        $worksheet->setMergeCells($aNewMergeCells); // replace the merge cells array
    }

    /**
     * Update protected cells when inserting/deleting rows/columns.
     *
     * @param Worksheet $worksheet The worksheet that we're editing
     * @param int $numberOfColumns Number of columns to insert/delete (negative values indicate deletion)
     * @param int $numberOfRows Number of rows to insert/delete (negative values indicate deletion)
     */
    protected function adjustProtectedCells(Worksheet $worksheet, int $numberOfColumns, int $numberOfRows): void
    {
        $aProtectedCells = $worksheet->getProtectedCellRanges();
        /** @var CellReferenceHelper */
        $cellReferenceHelper = $this->cellReferenceHelper;
        if ($numberOfRows >= 0 && $numberOfColumns >= 0) {
            foreach ($aProtectedCells as $key2 => $value) {
                $ranges = $value->allRanges();
                $newKey = $separator = '';
                foreach ($ranges as $range) {
                    $oldKey = $range[0] . (array_key_exists(1, $range) ? (':' . $range[1]) : '');
                    $newKey .= $separator . $this->updateCellReference($oldKey);
                    $separator = ' ';
                }
                if ($key2 !== $newKey) {
                    $worksheet->unprotectCells($key2);
                    $worksheet->protectCells($newKey, $value->getPassword(), true, $value->getName(), $value->getSecurityDescriptor());
                }
            }
        } else {
            foreach ($aProtectedCells as $key2 => $value) {
                $range = str_replace([' ', ',', "\0"], ["\0", ' ', ','], $key2);
                $extracted = Coordinate::extractAllCellReferencesInRange($range);
                $outArray = [];
                foreach ($extracted as $cellAddress) {
                    if (!$cellReferenceHelper->cellAddressInDeleteRange($cellAddress)) {
                        $outArray[$this->updateCellReference($cellAddress)] = 'x';
                    }
                }
                $outArray2 = Coordinate::mergeRangesInCollection($outArray);
                $newKey = implode(' ', array_keys($outArray2));
                if ($key2 !== $newKey) {
                    $worksheet->unprotectCells($key2);
                    $worksheet->protectCells($newKey, $value->getPassword(), true, $value->getName(), $value->getSecurityDescriptor());
                }
            }
        }
    }

    /**
     * Update column dimensions when inserting/deleting rows/columns.
     *
     * @param Worksheet $worksheet The worksheet that we're editing
     */
    protected function adjustColumnDimensions(Worksheet $worksheet): void
    {
        $aColumnDimensions = array_reverse($worksheet->getColumnDimensions(), true);
        if (!empty($aColumnDimensions)) {
            foreach ($aColumnDimensions as $objColumnDimension) {
                $newReference = $this->updateCellReference($objColumnDimension->getColumnIndex() . '1');
                [$newReference] = Coordinate::coordinateFromString($newReference);
                if ($objColumnDimension->getColumnIndex() !== $newReference) {
                    $objColumnDimension->setColumnIndex($newReference);
                }
            }

            $worksheet->refreshColumnDimensions();
        }
    }

    /**
     * Update row dimensions when inserting/deleting rows/columns.
     *
     * @param Worksheet $worksheet The worksheet that we're editing
     * @param int $beforeRow Number of the row we're inserting/deleting before
     * @param int $numberOfRows Number of rows to insert/delete (negative values indicate deletion)
     */
    protected function adjustRowDimensions(Worksheet $worksheet, int $beforeRow, int $numberOfRows): void
    {
        $aRowDimensions = array_reverse($worksheet->getRowDimensions(), true);
        if (!empty($aRowDimensions)) {
            foreach ($aRowDimensions as $objRowDimension) {
                $newReference = $this->updateCellReference('A' . $objRowDimension->getRowIndex());
                [, $newReference] = Coordinate::coordinateFromString($newReference);
                $newRoweference = (int) $newReference;
                if ($objRowDimension->getRowIndex() !== $newRoweference) {
                    $objRowDimension->setRowIndex($newRoweference);
                }
            }

            $worksheet->refreshRowDimensions();

            $copyDimension = $worksheet->getRowDimension($beforeRow - 1);
            for ($i = $beforeRow; $i <= $beforeRow - 1 + $numberOfRows; ++$i) {
                $newDimension = $worksheet->getRowDimension($i);
                $newDimension->setRowHeight($copyDimension->getRowHeight());
                $newDimension->setVisible($copyDimension->getVisible());
                $newDimension->setOutlineLevel($copyDimension->getOutlineLevel());
                $newDimension->setCollapsed($copyDimension->getCollapsed());
            }
        }
    }

    /**
     * Insert a new column or row, updating all possible related data.
     *
     * @param string $beforeCellAddress Insert before this cell address (e.g. 'A1')
     * @param int $numberOfColumns Number of columns to insert/delete (negative values indicate deletion)
     * @param int $numberOfRows Number of rows to insert/delete (negative values indicate deletion)
     * @param Worksheet $worksheet The worksheet that we're editing
     */
    public function insertNewBefore(
        string $beforeCellAddress,
        int $numberOfColumns,
        int $numberOfRows,
        Worksheet $worksheet
    ): void {
        $remove = ($numberOfColumns < 0 || $numberOfRows < 0);

        if (
            $this->cellReferenceHelper === null
            || $this->cellReferenceHelper->refreshRequired($beforeCellAddress, $numberOfColumns, $numberOfRows)
        ) {
            $this->cellReferenceHelper = new CellReferenceHelper($beforeCellAddress, $numberOfColumns, $numberOfRows);
        }

        // Get coordinate of $beforeCellAddress
        [$beforeColumn, $beforeRow, $beforeColumnString] = Coordinate::indexesFromString($beforeCellAddress);

        // Clear cells if we are removing columns or rows
        $highestColumn = $worksheet->getHighestColumn();
        $highestDataColumn = $worksheet->getHighestDataColumn();
        $highestRow = $worksheet->getHighestRow();
        $highestDataRow = $worksheet->getHighestDataRow();

        // 1. Clear column strips if we are removing columns
        if ($numberOfColumns < 0 && $beforeColumn - 2 + $numberOfColumns > 0) {
            $this->clearColumnStrips($highestRow, $beforeColumn, $numberOfColumns, $worksheet);
        }

        // 2. Clear row strips if we are removing rows
        if ($numberOfRows < 0 && $beforeRow - 1 + $numberOfRows > 0) {
            $this->clearRowStrips($highestColumn, $beforeColumn, $beforeRow, $numberOfRows, $worksheet);
        }

        // Find missing coordinates. This is important when inserting or deleting column before the last column
        $startRow = $startCol = 1;
        $startColString = 'A';
        if ($numberOfRows === 0) {
            $startCol = $beforeColumn;
            $startColString = $beforeColumnString;
        } elseif ($numberOfColumns === 0) {
            $startRow = $beforeRow;
        }
        $highColumn = Coordinate::columnIndexFromString($highestDataColumn);
        for ($row = $startRow; $row <= $highestDataRow; ++$row) {
            for ($col = $startCol, $colString = $startColString; $col <= $highColumn; ++$col, StringHelper::stringIncrement($colString)) {
                $worksheet->getCell("$colString$row"); // create cell if it doesn't exist
            }
        }

        $allCoordinates = $worksheet->getCoordinates();
        if ($remove) {
            // It's faster to reverse and pop than to use unshift, especially with large cell collections
            $allCoordinates = array_reverse($allCoordinates);
        }

        // Loop through cells, bottom-up, and change cell coordinate
        while ($coordinate = array_pop($allCoordinates)) {
            $cell = $worksheet->getCell($coordinate);
            $cellIndex = Coordinate::columnIndexFromString($cell->getColumn());

            // Don't update cells that are being removed
            if ($numberOfColumns < 0 && $cellIndex >= $beforeColumn + $numberOfColumns && $cellIndex < $beforeColumn) {
                continue;
            }

            // Should the cell be updated? Move value and cellXf index from one cell to another.
            if (($cellIndex >= $beforeColumn) && ($cell->getRow() >= $beforeRow)) {
                // New coordinate
                $newColumn = $cellIndex + $numberOfColumns;
                $newRow = $cell->getRow() + $numberOfRows;
                if ($newColumn > 0 && $newRow > 0 && $newColumn <= AddressRange::MAX_COLUMN_INT && $newRow <= AddressRange::MAX_ROW) {
                    $newCoordinate = Coordinate::stringFromColumnIndex($newColumn) . $newRow;
                    // Update cell styles
                    $worksheet->getCell($newCoordinate)
                        ->setXfIndex($cell->getXfIndex());

                    // Insert this cell at its new location
                    if ($cell->getDataType() === DataType::TYPE_FORMULA) {
                        // Formula should be adjusted
                        $worksheet->getCell($newCoordinate)
                            ->setValue(
                                $this->updateFormulaReferences(
                                    $cell->getValueString(),
                                    $beforeCellAddress,
                                    $numberOfColumns,
                                    $numberOfRows,
                                    $worksheet->getTitle(),
                                    true
                                )
                            );
                    } else {
                        // Cell value should not be adjusted
                        $worksheet->getCell($newCoordinate)
                            ->setValueExplicit($cell->getValue(), $cell->getDataType());
                    }
                }

                // Clear the original cell
                $worksheet->getCellCollection()
                    ->delete($coordinate);
            } else {
                /*    We don't need to update styles for rows/columns before our insertion position,
                        but we do still need to adjust any formulae in those cells                    */
                if ($cell->getDataType() === DataType::TYPE_FORMULA) {
                    // Formula should be adjusted
                    $cell->setValue(
                        $this->updateFormulaReferences(
                            $cell->getValueString(),
                            $beforeCellAddress,
                            $numberOfColumns,
                            $numberOfRows,
                            $worksheet->getTitle(),
                            true
                        )
                    );
                }
            }
        }

        // Duplicate styles for the newly inserted cells
        $highestColumn = $worksheet->getHighestColumn();
        $highestRow = $worksheet->getHighestRow();

        if ($numberOfColumns > 0 && $beforeColumn > 1) {
            $this->duplicateStylesByColumn($worksheet, $beforeColumn, $beforeRow, $highestRow, $numberOfColumns);
        }

        if ($numberOfRows > 0 && $beforeRow - 1 > 0) {
            $this->duplicateStylesByRow($worksheet, $beforeColumn, $beforeRow, $highestColumn, $numberOfRows);
        }

        // Update worksheet: column dimensions
        $this->adjustColumnDimensions($worksheet);

        // Update worksheet: row dimensions
        $this->adjustRowDimensions($worksheet, $beforeRow, $numberOfRows);

        //    Update worksheet: page breaks
        $this->adjustPageBreaks($worksheet, $numberOfColumns, $numberOfRows);

        //    Update worksheet: comments
        $this->adjustComments($worksheet);

        // Update worksheet: hyperlinks
        $this->adjustHyperlinks($worksheet, $numberOfColumns, $numberOfRows);

        // Update worksheet: conditional formatting styles
        $this->adjustConditionalFormatting($worksheet, $numberOfColumns, $numberOfRows);

        // Update worksheet: data validations
        $this->adjustDataValidations($worksheet, $numberOfColumns, $numberOfRows, $beforeCellAddress);

        // Update worksheet: merge cells
        $this->adjustMergeCells($worksheet);

        // Update worksheet: protected cells
        $this->adjustProtectedCells($worksheet, $numberOfColumns, $numberOfRows);

        // Update worksheet: autofilter
        $this->adjustAutoFilter($worksheet, $beforeCellAddress, $numberOfColumns);

        // Update worksheet: table
        $this->adjustTable($worksheet, $beforeCellAddress, $numberOfColumns);

        // Update worksheet: freeze pane
        if ($worksheet->getFreezePane()) {
            $splitCell = $worksheet->getFreezePane();
            $topLeftCell = $worksheet->getTopLeftCell() ?? '';

            $splitCell = $this->updateCellReference($splitCell);
            $topLeftCell = $this->updateCellReference($topLeftCell);

            $worksheet->freezePane($splitCell, $topLeftCell);
        }

        $this->updatePrintAreas($worksheet, $beforeCellAddress, $numberOfColumns, $numberOfRows);

        // Update worksheet: drawings
        $aDrawings = $worksheet->getDrawingCollection();
        foreach ($aDrawings as $objDrawing) {
            $newReference = $this->updateCellReference($objDrawing->getCoordinates());
            if ($objDrawing->getCoordinates() != $newReference) {
                $objDrawing->setCoordinates($newReference);
            }
            if ($objDrawing->getCoordinates2() !== '') {
                $newReference = $this->updateCellReference($objDrawing->getCoordinates2());
                if ($objDrawing->getCoordinates2() != $newReference) {
                    $objDrawing->setCoordinates2($newReference);
                }
            }
        }

        // Update workbook: define names
        if (count($worksheet->getParentOrThrow()->getDefinedNames()) > 0) {
            $this->updateDefinedNames($worksheet, $beforeCellAddress, $numberOfColumns, $numberOfRows);
        }

        $this->updateChartReferences($worksheet);

        // Garbage collect
        $worksheet->garbageCollect();
    }

    private function updateChartReferences(Worksheet $worksheet): void
    {
        // Several series can share the same category range.
        $updated = [];
        foreach ($worksheet->getParentOrThrow()->getAllSheets() as $sheet) {
            foreach ($sheet->getChartCollection() as $chart) {
                $sources = [$chart->getTitle(), $chart->getXAxisLabel(), $chart->getYAxisLabel()];
                foreach ($chart->getPlotArea()?->getPlotGroup() ?? [] as $group) {
                    foreach ([$group->getPlotLabels(), $group->getPlotCategories(), $group->getPlotValues(), $group->getPlotBubbleSizes()] as $values) {
                        array_push($sources, ...array_values($values));
                    }
                }
                $chartEx = $chart->getChartEx();
                if ($chartEx instanceof BoxWhisker) {
                    foreach ($chartEx->getSeries() as $series) {
                        array_push($sources, $series->getCategories(), $series->getLabel(), $series->getValues());
                    }
                }
                foreach ($sources as $source) {
                    if ($source === null || isset($updated[spl_object_id($source)])) {
                        continue;
                    }
                    $formula = $source instanceof Title ? $source->getCellReference() : $source->getDataSource();
                    if ($formula === null || $formula === '' || ($sheet !== $worksheet && !str_contains($formula, '!'))) {
                        continue;
                    }
                    $newFormula = $this->rewriteFormulaReferences($formula, $worksheet->getTitle(), true, false, $sheet);
                    if ($newFormula !== $formula) {
                        $updated[spl_object_id($source)] = true;
                        if ($source instanceof Title) {
                            $source->setCellReference($newFormula);
                        } else {
                            $source->setDataSource($newFormula);
                        }
                    }
                }
            }
        }
    }

    private function chartReferenceDeleted(string $reference): bool
    {
        foreach (explode(':', str_replace('$', '', $reference)) as $index => $cell) {
            // Test opposite corners so deleting column A cannot delete an entire row reference.
            if (ctype_digit($cell)) {
                $cell = ($index === 0 ? 'A' : AddressRange::MAX_COLUMN) . $cell;
            } elseif (ctype_alpha($cell)) {
                $cell .= $index === 0 ? '1' : AddressRange::MAX_ROW;
            }
            if (!self::isValidCellReference($cell) || !$this->cellReferenceHelper?->cellAddressInDeleteRange($cell)) {
                return false;
            }
        }

        return true;
    }

    private function updatePrintAreas(Worksheet $worksheet, string $beforeCellAddress, int $numberOfColumns, int $numberOfRows): void
    {
        $pageSetup = $worksheet->getPageSetup();
        if (!$pageSetup->isPrintAreaSet()) {
            return;
        }
        $printAreas = explode(',', $pageSetup->getPrintArea());
        $newPrintAreas = [];
        foreach ($printAreas as $printArea) {
            $result = $this->updatePrintArea($printArea, $beforeCellAddress, $numberOfColumns, $numberOfRows);
            if ($result !== '') {
                $newPrintAreas[] = $result;
            }
        }
        $result = implode(',', $newPrintAreas);
        if ($result === '') {
            $pageSetup->clearPrintArea();
        } else {
            $pageSetup->setPrintArea($result);
        }
    }

    private function updatePrintArea(string $printArea, string $beforeCellAddress, int $numberOfColumns, int $numberOfRows): string
    {
        $coordinates = Coordinate::indexesFromString($beforeCellAddress);
        if (preg_match('/^([A-Z]{1,3})(\d{1,7}):([A-Z]{1,3})(\d{1,7})$/i', $printArea, $matches) === 1) {
            $firstRow = (int) $matches[2];
            $lastRow = (int) $matches[4];
            $firstColumnString = $matches[1];
            $lastColumnString = $matches[3];
            if ($numberOfRows < 0) {
                $affectedRow = $coordinates[1] + $numberOfRows - 1;
                $lastAffectedRow = $coordinates[1] - 1;
                if ($affectedRow >= $firstRow && $affectedRow <= $lastRow) {
                    $newLastRow = max($affectedRow, $lastRow + $numberOfRows);
                    if ($newLastRow >= $firstRow) {
                        return $matches[1] . $matches[2] . ':' . $matches[3] . $newLastRow;
                    }

                    return '';
                }
                if ($lastAffectedRow >= $firstRow && $affectedRow <= $lastRow) {
                    $newFirstRow = $affectedRow + 1;
                    $newLastRow = $lastRow + $numberOfRows;
                    if ($newFirstRow >= 1 && $newLastRow >= $newFirstRow) {
                        return $matches[1] . $newFirstRow . ':' . $matches[3] . $newLastRow;
                    }

                    return '';
                }
            }
            if ($numberOfColumns < 0) {
                $firstColumnInt = Coordinate::columnIndexFromString($firstColumnString);
                $lastColumnInt = Coordinate::columnIndexFromString($lastColumnString);
                $affectedColumn = $coordinates[0] + $numberOfColumns - 1;
                $lastAffectedColumn = $coordinates[0] - 1;
                if ($affectedColumn >= $firstColumnInt && $affectedColumn <= $lastColumnInt) {
                    $newLastColumnInt = max($affectedColumn, $lastColumnInt + $numberOfColumns);
                    if ($newLastColumnInt >= $firstColumnInt) {
                        $newLastColumnString = Coordinate::stringFromColumnIndex($newLastColumnInt);

                        return $matches[1] . $matches[2] . ':' . $newLastColumnString . $matches[4];
                    }

                    return '';
                }
                if ($affectedColumn < $firstColumnInt && $lastAffectedColumn > $lastColumnInt) {
                    return '';
                }
                if ($lastAffectedColumn >= $firstColumnInt && $lastAffectedColumn <= $lastColumnInt) {
                    $newFirstColumn = $affectedColumn + 1;
                    $newLastColumn = $lastColumnInt + $numberOfColumns;
                    if ($newFirstColumn >= 1 && $newLastColumn >= $newFirstColumn) {
                        $firstString = Coordinate::stringFromColumnIndex($newFirstColumn);
                        $lastString = Coordinate::stringFromColumnIndex($newLastColumn);

                        return $firstString . $matches[2] . ':' . $lastString . $matches[4];
                    }

                    return '';
                }
            }
        }

        return $this->updateCellReference($printArea);
    }

    /** @return string[] */
    private static function splitFormulaBlocks(string $formula): array
    {
        if (strpbrk($formula, '"([') === false) {
            return [$formula];
        }

        // Only the named outer capture is returned by preg_split. Existing
        // function-pattern captures must not add extra alternating blocks.
        $function = self::REFERENCE_BEGIN . '(?<!!)' . Calculation::CALCULATION_REGEXP_FUNCTION;
        $brackets = "\\[(?:[^\\[\\]']++|'[\\[\\]#'])*+\\]";
        $pattern = '/(?n)(?<protected>"(?:[^"]++|"")*+(?:"|$)|' . $function
            . '|(?!' . self::SHEETNAME . '!)' . $brackets . ')|'
            . self::SHEETNAME . '!(*SKIP)(*F)/ui';

        return preg_split($pattern, $formula, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$formula];
    }

    private static function isCellFunctionCall(string $block): bool
    {
        if (!str_ends_with($block, '(')) {
            return false;
        }
        $name = strtoupper(ltrim(rtrim(substr($block, 0, -1)), '@'));

        return self::isValidCellReference($name) && !isset(Calculation::getFunctions()[$name]);
    }

    private static function isValidCellReference(string $reference): bool
    {
        if (preg_match('/^\$?([A-Z]{1,3})\$?([1-9][0-9]{0,6})$/iD', $reference, $parts) !== 1) {
            return false;
        }

        return (strlen($parts[1]) < strlen(AddressRange::MAX_COLUMN) || strcmp(strtoupper($parts[1]), AddressRange::MAX_COLUMN) <= 0)
            && (int) $parts[2] <= AddressRange::MAX_ROW;
    }

    private function updateFormulaRange(string $from, string $to, bool $includeAbsoluteReferences, bool $onlyAbsoluteReferences): string
    {
        if (ctype_digit(ltrim($from, '$'))) {
            if (self::isValidCellReference('A' . $from) && self::isValidCellReference('A' . $to)) {
                $from = substr($this->updateCellReference('$A' . $from, $includeAbsoluteReferences, $onlyAbsoluteReferences, true), 2);
                $to = substr($this->updateCellReference('$A' . $to, $includeAbsoluteReferences, $onlyAbsoluteReferences, false), 2);
            }
        } elseif (ctype_alpha(ltrim($from, '$'))) {
            if (self::isValidCellReference($from . '1') && self::isValidCellReference($to . '1')) {
                $from = substr($this->updateCellReference($from . '$1', $includeAbsoluteReferences, $onlyAbsoluteReferences, true), 0, -2);
                $to = substr($this->updateCellReference($to . '$1', $includeAbsoluteReferences, $onlyAbsoluteReferences, false), 0, -2);
            }
        } else {
            if (self::isValidCellReference($from)) {
                $from = $this->updateCellReference($from, $includeAbsoluteReferences, $onlyAbsoluteReferences, true);
            }
            if (self::isValidCellReference($to)) {
                $to = $this->updateCellReference($to, $includeAbsoluteReferences, $onlyAbsoluteReferences, false);
            }
        }

        return "$from:$to";
    }

    /**
     * Update references within formulas.
     *
     * @param string $formula Formula to update
     * @param string $beforeCellAddress Insert before this one
     * @param int $numberOfColumns Number of columns to insert
     * @param int $numberOfRows Number of rows to insert
     * @param string $worksheetName Worksheet name/title
     *
     * @return string Updated formula
     */
    public function updateFormulaReferences(
        string $formula = '',
        string $beforeCellAddress = 'A1',
        int $numberOfColumns = 0,
        int $numberOfRows = 0,
        string $worksheetName = '',
        bool $includeAbsoluteReferences = false,
        bool $onlyAbsoluteReferences = false
    ): string {
        $formulaLength = mb_strlen($formula);
        if (str_starts_with($formula, '=')) {
            --$formulaLength;
        }
        if ($formulaLength > Calculation::MAX_FORMULA_LENGTH) {
            throw new Exception('Formula exceeds the maximum supported length');
        }
        if (
            $this->cellReferenceHelper === null
            || $this->cellReferenceHelper->refreshRequired($beforeCellAddress, $numberOfColumns, $numberOfRows)
        ) {
            $this->cellReferenceHelper = new CellReferenceHelper($beforeCellAddress, $numberOfColumns, $numberOfRows);
        }

        return $this->rewriteFormulaReferences($formula, $worksheetName, $includeAbsoluteReferences, $onlyAbsoluteReferences);
    }

    private function rewriteFormulaReferences(
        string $formula,
        string $worksheetName,
        bool $includeAbsoluteReferences,
        bool $onlyAbsoluteReferences,
        ?Worksheet $chartSheet = null
    ): string {
        $referencePattern = self::REFERENCE_BEGIN . '(?<reference>' . self::CELL . '(?::' . self::CELL . ')?|'
            . self::ROW . ':' . self::ROW . '|' . self::COLUMN . ':' . self::COLUMN . ')' . self::REFERENCE_END;
        $sheetNameUpper = StringHelper::strToUpper($worksheetName);
        $formulaBlocks = self::splitFormulaBlocks($formula);
        foreach ($formulaBlocks as $index => $formulaBlock) {
            if ($index % 2 === 1 && !self::isCellFunctionCall($formulaBlock)) {
                continue;
            }
            $pattern = $referencePattern;
            if (str_contains($formulaBlock, '!')) {
                // Skip the whole sheet prefix even when it qualifies a defined name.
                $pattern = '(?:(?<sheet>' . self::SHEETNAME . ')!)?' . $pattern . '|' . self::SHEETNAME . '!(*SKIP)(*F)';
            }
            preg_match_all('/' . $pattern . '/mui', $formulaBlock, $matches, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
            $offset = 0;
            $updated = '';
            foreach ($matches as $match) {
                [$token, $start] = $match[0];
                $sheetName = $match['sheet'][0] ?? '';
                if ($chartSheet !== null && $sheetName === '' && $chartSheet->getTitle() !== $worksheetName) {
                    continue;
                }
                if ($sheetName !== '' && StringHelper::strToUpper(Worksheet::unApostrophizeTitle($sheetName)) !== $sheetNameUpper) {
                    continue;
                }

                $reference = $match['reference'][0];
                if ($chartSheet !== null && $this->chartReferenceDeleted($reference)) {
                    $sheetName = '';
                    $replacement = ExcelError::REF();
                } elseif (str_contains($reference, ':')) {
                    [$from, $to] = explode(':', $reference, 2);
                    $replacement = $this->updateFormulaRange($from, $to, $includeAbsoluteReferences, $onlyAbsoluteReferences);
                } else {
                    if (!self::isValidCellReference($reference)) {
                        continue;
                    }
                    // A cell can also be one end of a range whose other end is a defined name.
                    $previous = $start - 1;
                    while ($previous >= 0 && ctype_space($formulaBlock[$previous])) {
                        --$previous;
                    }
                    $next = $start + strlen($token);
                    while (isset($formulaBlock[$next]) && ctype_space($formulaBlock[$next])) {
                        ++$next;
                    }
                    $topLeft = ($formulaBlock[$next] ?? '') === ':' ? true
                        : (($previous >= 0 && $formulaBlock[$previous] === ':') ? false : null);
                    $replacement = $this->updateCellReference($reference, $includeAbsoluteReferences, $onlyAbsoluteReferences, $topLeft);
                }
                if ($replacement === $reference) {
                    continue;
                }
                if ($sheetName !== '') {
                    $prefix = $sheetName[0] === "'" ? "'" . str_replace("'", "''", $worksheetName) . "'" : $worksheetName;
                    $replacement = $prefix . '!' . $replacement;
                }
                $updated .= substr($formulaBlock, $offset, $start - $offset) . $replacement;
                $offset = $start + strlen($token);
            }
            if ($offset !== 0) {
                $formulaBlocks[$index] = $updated . substr($formulaBlock, $offset);
            }
        }

        //    Then rebuild the formula string
        return implode('', $formulaBlocks);
    }

    /**
     * Update all cell references within a formula, irrespective of worksheet.
     */
    public function updateFormulaReferencesAnyWorksheet(string $formula = '', int $numberOfColumns = 0, int $numberOfRows = 0): string
    {
        $formula = $this->updateCellReferencesAllWorksheets($formula, $numberOfColumns, $numberOfRows);

        if ($numberOfColumns !== 0) {
            $formula = $this->updateColumnRangesAllWorksheets($formula, $numberOfColumns);
        }

        if ($numberOfRows !== 0) {
            $formula = $this->updateRowRangesAllWorksheets($formula, $numberOfRows);
        }

        return $formula;
    }

    private function updateCellReferencesAllWorksheets(string $formula, int $numberOfColumns, int $numberOfRows): string
    {
        $splitCount = preg_match_all(
            '/' . Calculation::CALCULATION_REGEXP_CELLREF_RELATIVE . '/mui',
            $formula,
            $splitRanges,
            PREG_OFFSET_CAPTURE
        );

        $columnLengths = array_map('strlen', array_column($splitRanges[6], 0));
        $rowLengths = array_map('strlen', array_column($splitRanges[7], 0));
        $columnOffsets = array_column($splitRanges[6], 1);
        $rowOffsets = array_column($splitRanges[7], 1);

        $columns = $splitRanges[6];
        $rows = $splitRanges[7];

        while ($splitCount > 0) {
            --$splitCount;
            $columnLength = $columnLengths[$splitCount];
            $rowLength = $rowLengths[$splitCount];
            $columnOffset = $columnOffsets[$splitCount];
            $rowOffset = $rowOffsets[$splitCount];
            $column = $columns[$splitCount][0];
            $row = $rows[$splitCount][0];

            if ($column[0] !== '$') {
                $column = ((Coordinate::columnIndexFromString($column) + $numberOfColumns) % AddressRange::MAX_COLUMN_INT) ?: AddressRange::MAX_COLUMN_INT;
                $column = Coordinate::stringFromColumnIndex($column);
                $rowOffset -= ($columnLength - strlen($column));
                $formula = substr($formula, 0, $columnOffset) . $column . substr($formula, $columnOffset + $columnLength);
            }
            if (!empty($row) && $row[0] !== '$') {
                $row = (((int) $row + $numberOfRows) % AddressRange::MAX_ROW) ?: AddressRange::MAX_ROW;
                $formula = substr($formula, 0, $rowOffset) . $row . substr($formula, $rowOffset + $rowLength);
            }
        }

        return $formula;
    }

    private function updateColumnRangesAllWorksheets(string $formula, int $numberOfColumns): string
    {
        $splitCount = preg_match_all(
            '/' . Calculation::CALCULATION_REGEXP_COLUMNRANGE_RELATIVE . '/mui',
            $formula,
            $splitRanges,
            PREG_OFFSET_CAPTURE
        );

        $fromColumnLengths = array_map('strlen', array_column($splitRanges[1], 0));
        $fromColumnOffsets = array_column($splitRanges[1], 1);
        $toColumnLengths = array_map('strlen', array_column($splitRanges[2], 0));
        $toColumnOffsets = array_column($splitRanges[2], 1);

        $fromColumns = $splitRanges[1];
        $toColumns = $splitRanges[2];

        while ($splitCount > 0) {
            --$splitCount;
            $fromColumnLength = $fromColumnLengths[$splitCount];
            $toColumnLength = $toColumnLengths[$splitCount];
            $fromColumnOffset = $fromColumnOffsets[$splitCount];
            $toColumnOffset = $toColumnOffsets[$splitCount];
            $fromColumn = $fromColumns[$splitCount][0];
            $toColumn = $toColumns[$splitCount][0];

            if (!empty($fromColumn) && $fromColumn[0] !== '$') {
                $fromColumn = Coordinate::stringFromColumnIndex(Coordinate::columnIndexFromString($fromColumn) + $numberOfColumns);
                $formula = substr($formula, 0, $fromColumnOffset) . $fromColumn . substr($formula, $fromColumnOffset + $fromColumnLength);
            }
            if (!empty($toColumn) && $toColumn[0] !== '$') {
                $toColumn = Coordinate::stringFromColumnIndex(Coordinate::columnIndexFromString($toColumn) + $numberOfColumns);
                $formula = substr($formula, 0, $toColumnOffset) . $toColumn . substr($formula, $toColumnOffset + $toColumnLength);
            }
        }

        return $formula;
    }

    private function updateRowRangesAllWorksheets(string $formula, int $numberOfRows): string
    {
        $splitCount = preg_match_all(
            '/' . Calculation::CALCULATION_REGEXP_ROWRANGE_RELATIVE . '/mui',
            $formula,
            $splitRanges,
            PREG_OFFSET_CAPTURE
        );

        $fromRowLengths = array_map('strlen', array_column($splitRanges[1], 0));
        $fromRowOffsets = array_column($splitRanges[1], 1);
        $toRowLengths = array_map('strlen', array_column($splitRanges[2], 0));
        $toRowOffsets = array_column($splitRanges[2], 1);

        $fromRows = $splitRanges[1];
        $toRows = $splitRanges[2];

        while ($splitCount > 0) {
            --$splitCount;
            $fromRowLength = $fromRowLengths[$splitCount];
            $toRowLength = $toRowLengths[$splitCount];
            $fromRowOffset = $fromRowOffsets[$splitCount];
            $toRowOffset = $toRowOffsets[$splitCount];
            $fromRow = $fromRows[$splitCount][0];
            $toRow = $toRows[$splitCount][0];

            if (!empty($fromRow) && $fromRow[0] !== '$') {
                $fromRow = (int) $fromRow + $numberOfRows;
                $formula = substr($formula, 0, $fromRowOffset) . $fromRow . substr($formula, $fromRowOffset + $fromRowLength);
            }
            if (!empty($toRow) && $toRow[0] !== '$') {
                $toRow = (int) $toRow + $numberOfRows;
                $formula = substr($formula, 0, $toRowOffset) . $toRow . substr($formula, $toRowOffset + $toRowLength);
            }
        }

        return $formula;
    }

    /**
     * Update cell reference.
     *
     * @param string $cellReference Cell address or range of addresses
     *
     * @return string Updated cell range
     */
    private function updateCellReference(string $cellReference = 'A1', bool $includeAbsoluteReferences = false, bool $onlyAbsoluteReferences = false, ?bool $topLeft = null)
    {
        // Is it in another worksheet? Will not have to update anything.
        if (str_contains($cellReference, '!')) {
            return $cellReference;
        }
        // Is it a range or a single cell?
        if (!Coordinate::coordinateIsRange($cellReference)) {
            // Single cell
            /** @var CellReferenceHelper */
            $cellReferenceHelper = $this->cellReferenceHelper;

            return $cellReferenceHelper->updateCellReference($cellReference, $includeAbsoluteReferences, $onlyAbsoluteReferences, $topLeft);
        }

        // Range
        return $this->updateCellRange($cellReference, $includeAbsoluteReferences, $onlyAbsoluteReferences);
    }

    /**
     * Update named formulae (i.e. containing worksheet references / named ranges).
     *
     * @param Spreadsheet $spreadsheet Object to update
     * @param string $oldName Old name (name to replace)
     * @param string $newName New name
     */
    public function updateNamedFormulae(Spreadsheet $spreadsheet, string $oldName = '', string $newName = ''): void
    {
        if ($oldName == '') {
            return;
        }

        foreach ($spreadsheet->getWorksheetIterator() as $sheet) {
            foreach ($sheet->getCoordinates(false) as $coordinate) {
                $cell = $sheet->getCell($coordinate);
                if ($cell->getDataType() === DataType::TYPE_FORMULA) {
                    $formula = $cell->getValueString();
                    if (str_contains($formula, $oldName)) {
                        $formula = str_replace("'" . $oldName . "'!", "'" . $newName . "'!", $formula);
                        $formula = str_replace($oldName . '!', $newName . '!', $formula);
                        $cell->setValueExplicit($formula, DataType::TYPE_FORMULA);
                    }
                }
            }
        }
    }

    private function updateDefinedNames(Worksheet $worksheet, string $beforeCellAddress, int $numberOfColumns, int $numberOfRows): void
    {
        foreach ($worksheet->getParentOrThrow()->getDefinedNames() as $definedName) {
            if ($definedName->isFormula() === false) {
                $this->updateNamedRange($definedName, $worksheet, $beforeCellAddress, $numberOfColumns, $numberOfRows);
            } else {
                $this->updateNamedFormula($definedName, $worksheet, $beforeCellAddress, $numberOfColumns, $numberOfRows);
            }
        }
    }

    private function updateNamedRange(DefinedName $definedName, Worksheet $worksheet, string $beforeCellAddress, int $numberOfColumns, int $numberOfRows): void
    {
        $cellAddress = $definedName->getValue();
        if ($definedName->getWorksheet() === $worksheet) {
            /**
             * If we delete the entire range that is referenced by a Named Range, MS Excel sets the value to #REF!
             * PhpSpreadsheet still only does a basic adjustment, so the Named Range will still reference Cells.
             * Note that this applies only when deleting columns/rows; subsequent insertion won't fix the #REF!
             * TODO Can we work out a method to identify Named Ranges that cease to be valid, so that we can replace
             *      them with a #REF!
             */
            // The value may or may not start with '=' (the Xlsx reader loads it without one,
            // usually prefixed with the sheet name); both forms are updated the same way.
            $formula = $this->updateFormulaReferences($cellAddress, $beforeCellAddress, $numberOfColumns, $numberOfRows, $worksheet->getTitle(), true, true);
            $definedName->setValue($formula);
        }
    }

    private function updateNamedFormula(DefinedName $definedName, Worksheet $worksheet, string $beforeCellAddress, int $numberOfColumns, int $numberOfRows): void
    {
        if ($definedName->getWorksheet() === $worksheet) {
            /**
             * If we delete the entire range that is referenced by a Named Formula, MS Excel sets the value to #REF!
             * PhpSpreadsheet still only does a basic adjustment, so the Named Formula will still reference Cells.
             * Note that this applies only when deleting columns/rows; subsequent insertion won't fix the #REF!
             * TODO Can we work out a method to identify Named Ranges that cease to be valid, so that we can replace
             *      them with a #REF!
             */
            $formula = $definedName->getValue();
            $formula = $this->updateFormulaReferences($formula, $beforeCellAddress, $numberOfColumns, $numberOfRows, $worksheet->getTitle(), true);
            $definedName->setValue($formula);
        }
    }

    /**
     * Update cell range.
     *
     * @param string $cellRange Cell range    (e.g. 'B2:D4', 'B:C' or '2:3')
     *
     * @return string Updated cell range
     */
    private function updateCellRange(string $cellRange = 'A1:A1', bool $includeAbsoluteReferences = false, bool $onlyAbsoluteReferences = false): string
    {
        if (!Coordinate::coordinateIsRange($cellRange)) {
            throw new Exception('Only cell ranges may be passed to this method.');
        }

        // Update range
        $range = Coordinate::splitRange($cellRange);
        $ic = count($range);
        for ($i = 0; $i < $ic; ++$i) {
            $jc = count($range[$i]);
            for ($j = 0; $j < $jc; ++$j) {
                /** @var CellReferenceHelper */
                $cellReferenceHelper = $this->cellReferenceHelper;
                if (ctype_alpha($range[$i][$j])) {
                    $range[$i][$j] = Coordinate::coordinateFromString(
                        $cellReferenceHelper->updateCellReference($range[$i][$j] . '1', $includeAbsoluteReferences, $onlyAbsoluteReferences, null)
                    )[0];
                } elseif (ctype_digit($range[$i][$j])) {
                    $range[$i][$j] = Coordinate::coordinateFromString(
                        $cellReferenceHelper->updateCellReference('A' . $range[$i][$j], $includeAbsoluteReferences, $onlyAbsoluteReferences, null)
                    )[1];
                } else {
                    $range[$i][$j] = $cellReferenceHelper->updateCellReference($range[$i][$j], $includeAbsoluteReferences, $onlyAbsoluteReferences, null);
                }
            }
        }

        // Recreate range string
        return Coordinate::buildRange($range);
    }

    private function clearColumnStrips(int $highestRow, int $beforeColumn, int $numberOfColumns, Worksheet $worksheet): void
    {
        $startColumnId = Coordinate::stringFromColumnIndex($beforeColumn + $numberOfColumns);
        $endColumnId = Coordinate::stringFromColumnIndex($beforeColumn);

        for ($row = 1; $row <= $highestRow - 1; ++$row) {
            for ($column = $startColumnId; $column !== $endColumnId; StringHelper::stringIncrement($column)) {
                $coordinate = $column . $row;
                $this->clearStripCell($worksheet, $coordinate);
            }
        }
    }

    private function clearRowStrips(string $highestColumn, int $beforeColumn, int $beforeRow, int $numberOfRows, Worksheet $worksheet): void
    {
        $startColumnId = Coordinate::stringFromColumnIndex($beforeColumn);
        StringHelper::stringIncrement($highestColumn);

        for ($column = $startColumnId; $column !== $highestColumn; StringHelper::stringIncrement($column)) {
            for ($row = $beforeRow + $numberOfRows; $row <= $beforeRow - 1; ++$row) {
                $coordinate = $column . $row;
                $this->clearStripCell($worksheet, $coordinate);
            }
        }
    }

    private function clearStripCell(Worksheet $worksheet, string $coordinate): void
    {
        $worksheet->removeConditionalStyles($coordinate);
        $worksheet->setHyperlink($coordinate, null, false);
        $worksheet->setDataValidation($coordinate);
        $worksheet->removeComment($coordinate);

        if ($worksheet->cellExists($coordinate)) {
            $worksheet->getCell($coordinate)->setValueExplicit(null, DataType::TYPE_NULL);
            $worksheet->getCell($coordinate)->setXfIndex(0);
        }
    }

    private function adjustAutoFilter(Worksheet $worksheet, string $beforeCellAddress, int $numberOfColumns): void
    {
        $autoFilter = $worksheet->getAutoFilter();
        $autoFilterRange = $autoFilter->getRange();
        if (!empty($autoFilterRange)) {
            if ($numberOfColumns !== 0) {
                $autoFilterColumns = $autoFilter->getColumns();
                if (count($autoFilterColumns) > 0) {
                    $column = '';
                    $row = 0;
                    sscanf($beforeCellAddress, '%[A-Z]%d', $column, $row);
                    $columnIndex = Coordinate::columnIndexFromString((string) $column);
                    [$rangeStart, $rangeEnd] = Coordinate::rangeBoundaries($autoFilterRange);
                    if ($columnIndex <= $rangeEnd[0]) {
                        if ($numberOfColumns < 0) {
                            $this->adjustAutoFilterDeleteRules($columnIndex, $numberOfColumns, $autoFilterColumns, $autoFilter);
                        }
                        $startCol = ($columnIndex > $rangeStart[0]) ? $columnIndex : $rangeStart[0];

                        //    Shuffle columns in autofilter range
                        if ($numberOfColumns > 0) {
                            $this->adjustAutoFilterInsert($startCol, $numberOfColumns, $rangeEnd[0], $autoFilter);
                        } else {
                            $this->adjustAutoFilterDelete($startCol, $numberOfColumns, $rangeEnd[0], $autoFilter);
                        }
                    }
                }
            }

            $worksheet->setAutoFilter(
                $this->updateCellReference($autoFilterRange)
            );
        }
    }

    /** @param mixed[] $autoFilterColumns */
    private function adjustAutoFilterDeleteRules(int $columnIndex, int $numberOfColumns, array $autoFilterColumns, AutoFilter $autoFilter): void
    {
        // If we're actually deleting any columns that fall within the autofilter range,
        //    then we delete any rules for those columns
        $deleteColumn = $columnIndex + $numberOfColumns - 1;
        $deleteCount = abs($numberOfColumns);

        for ($i = 1; $i <= $deleteCount; ++$i) {
            $columnName = Coordinate::stringFromColumnIndex($deleteColumn + 1);
            if (isset($autoFilterColumns[$columnName])) {
                $autoFilter->clearColumn($columnName);
            }
            ++$deleteColumn;
        }
    }

    private function adjustAutoFilterInsert(int $startCol, int $numberOfColumns, int $rangeEnd, AutoFilter $autoFilter): void
    {
        $startColRef = $startCol;
        $endColRef = $rangeEnd;
        $toColRef = $rangeEnd + $numberOfColumns;

        do {
            $autoFilter->shiftColumn(
                Coordinate::stringFromColumnIndex($endColRef),
                Coordinate::stringFromColumnIndex($toColRef)
            );
            --$endColRef;
            --$toColRef;
        } while ($startColRef <= $endColRef);
    }

    private function adjustAutoFilterDelete(int $startCol, int $numberOfColumns, int $rangeEnd, AutoFilter $autoFilter): void
    {
        // For delete, we shuffle from beginning to end to avoid overwriting
        $startColID = Coordinate::stringFromColumnIndex($startCol);
        $toColID = Coordinate::stringFromColumnIndex($startCol + $numberOfColumns);
        $endColID = Coordinate::stringFromColumnIndex($rangeEnd + 1);

        do {
            $autoFilter->shiftColumn($startColID, $toColID);
            StringHelper::stringIncrement($toColID);
            StringHelper::stringIncrement($startColID);
        } while ($startColID !== $endColID);
    }

    private function adjustTable(Worksheet $worksheet, string $beforeCellAddress, int $numberOfColumns): void
    {
        $tableCollection = $worksheet->getTableCollection();

        foreach ($tableCollection as $table) {
            $tableRange = $table->getRange();
            if (!empty($tableRange)) {
                if ($numberOfColumns !== 0) {
                    $tableColumns = $table->getColumns();
                    if (count($tableColumns) > 0) {
                        $column = '';
                        $row = 0;
                        sscanf($beforeCellAddress, '%[A-Z]%d', $column, $row);
                        $columnIndex = Coordinate::columnIndexFromString((string) $column);
                        [$rangeStart, $rangeEnd] = Coordinate::rangeBoundaries($tableRange);
                        if ($columnIndex <= $rangeEnd[0]) {
                            if ($numberOfColumns < 0) {
                                $this->adjustTableDeleteRules($columnIndex, $numberOfColumns, $tableColumns, $table);
                            }
                            $startCol = ($columnIndex > $rangeStart[0]) ? $columnIndex : $rangeStart[0];

                            //    Shuffle columns in table range
                            if ($numberOfColumns > 0) {
                                $this->adjustTableInsert($startCol, $numberOfColumns, $rangeEnd[0], $table);
                            } else {
                                $this->adjustTableDelete($startCol, $numberOfColumns, $rangeEnd[0], $table);
                            }
                        }
                    }
                }

                $table->setRange($this->updateCellReference($tableRange));
            }
        }
    }

    /** @param mixed[] $tableColumns */
    private function adjustTableDeleteRules(int $columnIndex, int $numberOfColumns, array $tableColumns, Table $table): void
    {
        // If we're actually deleting any columns that fall within the table range,
        //    then we delete any rules for those columns
        $deleteColumn = $columnIndex + $numberOfColumns - 1;
        $deleteCount = abs($numberOfColumns);

        for ($i = 1; $i <= $deleteCount; ++$i) {
            $columnName = Coordinate::stringFromColumnIndex($deleteColumn + 1);
            if (isset($tableColumns[$columnName])) {
                $table->clearColumn($columnName);
            }
            ++$deleteColumn;
        }
    }

    private function adjustTableInsert(int $startCol, int $numberOfColumns, int $rangeEnd, Table $table): void
    {
        $startColRef = $startCol;
        $endColRef = $rangeEnd;
        $toColRef = $rangeEnd + $numberOfColumns;

        do {
            $table->shiftColumn(
                Coordinate::stringFromColumnIndex($endColRef),
                Coordinate::stringFromColumnIndex($toColRef)
            );
            --$endColRef;
            --$toColRef;
        } while ($startColRef <= $endColRef);
    }

    private function adjustTableDelete(int $startCol, int $numberOfColumns, int $rangeEnd, Table $table): void
    {
        // For delete, we shuffle from beginning to end to avoid overwriting
        $startColID = Coordinate::stringFromColumnIndex($startCol);
        $toColID = Coordinate::stringFromColumnIndex($startCol + $numberOfColumns);
        $endColID = Coordinate::stringFromColumnIndex($rangeEnd + 1);

        do {
            $table->shiftColumn($startColID, $toColID);
            StringHelper::stringIncrement($toColID);
            StringHelper::stringIncrement($startColID);
        } while ($startColID !== $endColID);
    }

    private function duplicateStylesByColumn(Worksheet $worksheet, int $beforeColumn, int $beforeRow, int $highestRow, int $numberOfColumns): void
    {
        $beforeColumnName = Coordinate::stringFromColumnIndex($beforeColumn - 1);
        for ($i = $beforeRow; $i <= $highestRow; ++$i) {
            // Style
            $coordinate = $beforeColumnName . $i;
            if ($worksheet->cellExists($coordinate)) {
                $xfIndex = $worksheet->getCell($coordinate)->getXfIndex();
                for ($j = $beforeColumn; $j <= $beforeColumn - 1 + $numberOfColumns; ++$j) {
                    if (!empty($xfIndex) || $worksheet->cellExists([$j, $i])) {
                        $worksheet->getCell([$j, $i])->setXfIndex($xfIndex);
                    }
                }
            }
        }
    }

    private function duplicateStylesByRow(Worksheet $worksheet, int $beforeColumn, int $beforeRow, string $highestColumn, int $numberOfRows): void
    {
        $highestColumnIndex = Coordinate::columnIndexFromString($highestColumn);
        for ($i = $beforeColumn; $i <= $highestColumnIndex; ++$i) {
            // Style
            $coordinate = Coordinate::stringFromColumnIndex($i) . ($beforeRow - 1);
            if ($worksheet->cellExists($coordinate)) {
                $xfIndex = $worksheet->getCell($coordinate)->getXfIndex();
                for ($j = $beforeRow; $j <= $beforeRow - 1 + $numberOfRows; ++$j) {
                    if (!empty($xfIndex) || $worksheet->cellExists([$i, $j])) {
                        $worksheet->getCell(Coordinate::stringFromColumnIndex($i) . $j)->setXfIndex($xfIndex);
                    }
                }
            }
        }
    }

    /**
     * __clone implementation. Cloning should not be allowed in a Singleton!
     */
    final public function __clone()
    {
        throw new Exception('Cloning a Singleton is not allowed!');
    }
}
