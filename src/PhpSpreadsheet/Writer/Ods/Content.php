<?php

namespace PhpOffice\PhpSpreadsheet\Writer\Ods;

use Composer\Pcre\Preg;
use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\Calculation\Exception as CalculationException;
use PhpOffice\PhpSpreadsheet\Calculation\Information\ErrorValue;
use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Shared\XMLWriter;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\BaseDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\RowCellIterator;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Ods;
use PhpOffice\PhpSpreadsheet\Writer\Ods\Cell\Comment;
use PhpOffice\PhpSpreadsheet\Writer\Ods\Cell\Style;

/**
 * @author     Alexander Pervakov <frost-nzcr4@jagmort.com>
 */
class Content extends WriterPart
{
    /**
     * Control characters which are not allowed in XML 1.0.
     * An Ods file containing them cannot be opened, so they are left out.
     */
    public const INVALID_XML_CHARACTERS = '/[\x00-\x08\x0B\x0C\x0E-\x1F]/';

    private readonly Formula $formulaConvertor;

    private readonly Drawing $drawingWriter;

    private int $drawingIndex = 0;

    /**
     * Set parent Ods writer.
     */
    public function __construct(Ods $writer)
    {
        parent::__construct($writer);

        $this->formulaConvertor = new Formula($this->getParentWriter()->getSpreadsheet()->getDefinedNames());
        $this->drawingWriter = new Drawing($writer);
    }

    /**
     * Write content.xml to XML format.
     *
     * @return string XML Output
     */
    public function write(): string
    {
        $objWriter = null;
        if ($this->getParentWriter()->getUseDiskCaching()) {
            $objWriter = new XMLWriter(XMLWriter::STORAGE_DISK, $this->getParentWriter()->getDiskCachingDirectory());
        } else {
            $objWriter = new XMLWriter(XMLWriter::STORAGE_MEMORY);
        }

        // XML header
        $objWriter->startDocument('1.0', 'UTF-8');

        // Content
        $objWriter->startElement('office:document-content');
        $objWriter->writeAttribute('xmlns:office', 'urn:oasis:names:tc:opendocument:xmlns:office:1.0');
        $objWriter->writeAttribute('xmlns:style', 'urn:oasis:names:tc:opendocument:xmlns:style:1.0');
        $objWriter->writeAttribute('xmlns:text', 'urn:oasis:names:tc:opendocument:xmlns:text:1.0');
        $objWriter->writeAttribute('xmlns:table', 'urn:oasis:names:tc:opendocument:xmlns:table:1.0');
        $objWriter->writeAttribute('xmlns:draw', 'urn:oasis:names:tc:opendocument:xmlns:drawing:1.0');
        $objWriter->writeAttribute('xmlns:fo', 'urn:oasis:names:tc:opendocument:xmlns:xsl-fo-compatible:1.0');
        $objWriter->writeAttribute('xmlns:xlink', 'http://www.w3.org/1999/xlink');
        $objWriter->writeAttribute('xmlns:dc', 'http://purl.org/dc/elements/1.1/');
        $objWriter->writeAttribute('xmlns:meta', 'urn:oasis:names:tc:opendocument:xmlns:meta:1.0');
        $objWriter->writeAttribute('xmlns:number', 'urn:oasis:names:tc:opendocument:xmlns:datastyle:1.0');
        $objWriter->writeAttribute('xmlns:presentation', 'urn:oasis:names:tc:opendocument:xmlns:presentation:1.0');
        $objWriter->writeAttribute('xmlns:svg', 'urn:oasis:names:tc:opendocument:xmlns:svg-compatible:1.0');
        $objWriter->writeAttribute('xmlns:chart', 'urn:oasis:names:tc:opendocument:xmlns:chart:1.0');
        $objWriter->writeAttribute('xmlns:dr3d', 'urn:oasis:names:tc:opendocument:xmlns:dr3d:1.0');
        $objWriter->writeAttribute('xmlns:math', 'http://www.w3.org/1998/Math/MathML');
        $objWriter->writeAttribute('xmlns:form', 'urn:oasis:names:tc:opendocument:xmlns:form:1.0');
        $objWriter->writeAttribute('xmlns:script', 'urn:oasis:names:tc:opendocument:xmlns:script:1.0');
        $objWriter->writeAttribute('xmlns:ooo', 'http://openoffice.org/2004/office');
        $objWriter->writeAttribute('xmlns:ooow', 'http://openoffice.org/2004/writer');
        $objWriter->writeAttribute('xmlns:oooc', 'http://openoffice.org/2004/calc');
        $objWriter->writeAttribute('xmlns:dom', 'http://www.w3.org/2001/xml-events');
        $objWriter->writeAttribute('xmlns:xforms', 'http://www.w3.org/2002/xforms');
        $objWriter->writeAttribute('xmlns:xsd', 'http://www.w3.org/2001/XMLSchema');
        $objWriter->writeAttribute('xmlns:xsi', 'http://www.w3.org/2001/XMLSchema-instance');
        $objWriter->writeAttribute('xmlns:rpt', 'http://openoffice.org/2005/report');
        $objWriter->writeAttribute('xmlns:of', 'urn:oasis:names:tc:opendocument:xmlns:of:1.2');
        $objWriter->writeAttribute('xmlns:xhtml', 'http://www.w3.org/1999/xhtml');
        $objWriter->writeAttribute('xmlns:grddl', 'http://www.w3.org/2003/g/data-view#');
        $objWriter->writeAttribute('xmlns:tableooo', 'http://openoffice.org/2009/table');
        $objWriter->writeAttribute('xmlns:calcext', 'urn:org:documentfoundation:names:experimental:calc:xmlns:calcext:1.0');
        $objWriter->writeAttribute('xmlns:field', 'urn:openoffice:names:experimental:ooo-ms-interop:xmlns:field:1.0');
        $objWriter->writeAttribute('xmlns:formx', 'urn:openoffice:names:experimental:ooxml-odf-interop:xmlns:form:1.0');
        $objWriter->writeAttribute('xmlns:css3t', 'http://www.w3.org/TR/css3-text/');
        $objWriter->writeAttribute('office:version', '1.2');

        $objWriter->writeElement('office:scripts');
        $objWriter->writeElement('office:font-face-decls');

        // Styles XF
        $objWriter->startElement('office:automatic-styles');
        $this->writeXfStyles($objWriter, $this->getParentWriter()->getSpreadsheet());
        $this->drawingWriter->writeGraphicStyles($objWriter, $this->getParentWriter()->getSpreadsheet());
        $objWriter->endElement();

        $objWriter->startElement('office:body');
        $objWriter->startElement('office:spreadsheet');
        $objWriter->writeElement('table:calculation-settings');

        $this->writeSheets($objWriter);

        // Defined names (ranges and formulae), then the database ranges, in the order of the schema
        (new NamedExpressions($objWriter, $this->getParentWriter()->getSpreadsheet(), $this->formulaConvertor))->write();
        (new AutoFilters($objWriter, $this->getParentWriter()->getSpreadsheet()))->write();

        $objWriter->endElement();
        $objWriter->endElement();
        $objWriter->endElement();

        return $objWriter->getData();
    }

    /**
     * Get drawing writer instance.
     */
    public function getDrawingWriter(): Drawing
    {
        return $this->drawingWriter;
    }

    /**
     * Write sheets.
     */
    private function writeSheets(XMLWriter $objWriter): void
    {
        $spreadsheet = $this->getParentWriter()->getSpreadsheet();
        $sheetCount = $spreadsheet->getSheetCount();
        for ($sheetIndex = 0; $sheetIndex < $sheetCount; ++$sheetIndex) {
            $spreadsheet->getSheet($sheetIndex)->calculateArrays($this->getParentWriter()->getPreCalculateFormulas());
            $objWriter->startElement('table:table');
            $objWriter->writeAttribute('table:name', $spreadsheet->getSheet($sheetIndex)->getTitle());
            $objWriter->writeAttribute('table:style-name', Style::TABLE_STYLE_PREFIX . (string) ($sheetIndex + 1));
            $objWriter->writeElement('office:forms');
            $lastColumn = 0;
            foreach ($spreadsheet->getSheet($sheetIndex)->getColumnDimensions() as $columnDimension) {
                $thisColumn = $columnDimension->getColumnNumeric();
                $emptyColumns = $thisColumn - $lastColumn - 1;
                if ($emptyColumns > 0) {
                    $objWriter->startElement('table:table-column');
                    $objWriter->writeAttribute('table:number-columns-repeated', (string) $emptyColumns);
                    $objWriter->endElement();
                }
                $lastColumn = $thisColumn;
                $objWriter->startElement('table:table-column');
                $objWriter->writeAttribute(
                    'table:style-name',
                    sprintf('%s_%d_%d', Style::COLUMN_STYLE_PREFIX, $sheetIndex, $columnDimension->getColumnNumeric())
                );
                $objWriter->endElement();
            }
            $this->writeRows($objWriter, $spreadsheet->getSheet($sheetIndex), $sheetIndex);
            $objWriter->endElement();
        }
    }

    /**
     * Write rows of the specified sheet.
     */
    private function writeRows(XMLWriter $objWriter, Worksheet $sheet, int $sheetIndex): void
    {
        $spanRow = 0;
        $rows = $sheet->getRowIterator();

        // Build a map of drawings by their row position
        /** @var array<int, array<int, array{drawing: BaseDrawing, index: int}>> */
        $drawingsByRow = [];
        foreach ($sheet->getDrawingCollection() as $drawing) {
            ++$this->drawingIndex;
            $coordinates = Coordinate::coordinateFromString($drawing->getCoordinates());
            $row = (int) $coordinates[1];
            if (!isset($drawingsByRow[$row])) {
                $drawingsByRow[$row] = [];
            }
            $drawingsByRow[$row][] = ['drawing' => $drawing, 'index' => $this->drawingIndex];
        }

        foreach ($rows as $row) {
            $cellIterator = $row->getCellIterator(iterateOnlyExistingCells: true);
            $cellIterator->rewind();
            $rowStyleExists = $sheet->rowDimensionExists($row->getRowIndex()) && $sheet->getRowDimension($row->getRowIndex())->getRowHeight() > 0;
            $rowIndex = $row->getRowIndex();
            if ($cellIterator->valid() || $rowStyleExists || isset($drawingsByRow[$rowIndex])) {
                if ($spanRow) {
                    $objWriter->startElement('table:table-row');
                    $objWriter->writeAttribute(
                        'table:number-rows-repeated',
                        (string) $spanRow
                    );
                    $objWriter->endElement();
                    $spanRow = 0;
                }
                $objWriter->startElement('table:table-row');
                if ($rowStyleExists) {
                    $objWriter->writeAttribute(
                        'table:style-name',
                        sprintf('%s_%d_%d', Style::ROW_STYLE_PREFIX, $sheetIndex, $rowIndex)
                    );
                } elseif ($sheet->getDefaultRowDimension()->getRowHeight() > 0.0 && !$sheet->getRowDimension($rowIndex)->getCustomFormat()) {
                    $objWriter->writeAttribute(
                        'table:style-name',
                        sprintf('%s%d', Style::ROW_STYLE_PREFIX, $sheetIndex)
                    );
                }
                $this->writeCells($objWriter, $cellIterator, $drawingsByRow, $rowIndex, $sheet);
                $objWriter->endElement();
            } else {
                ++$spanRow;
            }
        }
    }

    /**
     * Write cells of the specified row.
     *
     * @param array<int, array<int, array{drawing: BaseDrawing, index: int}>> $drawingsByRow
     */
    private function writeCells(XMLWriter $objWriter, RowCellIterator $cells, array $drawingsByRow, int $rowIndex, Worksheet $sheet): void
    {
        $prevColumn = -1;
        // Get drawings for this row
        $rowDrawings = $drawingsByRow[$rowIndex] ?? [];
        $drawingsByColumn = [];
        foreach ($rowDrawings as $drawingData) {
            $coordinates = Coordinate::coordinateFromString($drawingData['drawing']->getCoordinates());
            $column = Coordinate::columnIndexFromString($coordinates[0]) - 1;
            $drawingsByColumn[$column] = $drawingData;
        }
        foreach ($cells as $cell) {
            /** @var Cell $cell */
            $column = Coordinate::columnIndexFromString($cell->getColumn()) - 1;
            $attributes = $cell->getFormulaAttributes() ?? [];

            $this->writeCellSpan($objWriter, $column, $prevColumn);
            $objWriter->startElement('table:table-cell');
            $this->writeCellMerge($objWriter, $cell);

            // Style XF
            $style = $cell->getXfIndex();
            $objWriter->writeAttribute('table:style-name', Style::CELL_STYLE_PREFIX . $style);

            switch ($cell->getDataType()) {
                case DataType::TYPE_BOOL:
                    $objWriter->writeAttribute('office:value-type', 'boolean');
                    $objWriter->writeAttribute('office:boolean-value', $cell->getValue() ? 'true' : 'false');
                    $this->writeCellText($objWriter, $cell, Calculation::getInstance()->getLocaleBoolean($cell->getValue() ? 'TRUE' : 'FALSE'));

                    break;
                case DataType::TYPE_ERROR:
                    $error = $cell->getValueString();
                    $objWriter->writeAttribute('office:value-type', 'string');
                    $objWriter->writeAttribute(
                        'office:string-value',
                        $error
                    );
                    $objWriter->writeAttribute('calcext:value-type', 'error');
                    $this->writeCellText($objWriter, $cell, $error);

                    break;
                case DataType::TYPE_FORMULA:
                    $formulaValue = $cell->getValueString();
                    $formulaValueCalc = $formulaValue;
                    if ($this->getParentWriter()->getPreCalculateFormulas()) {
                        try {
                            $formulaValue = $cell->getCalculatedValueString();
                            $formulaValueCalc = $cell->getCalculatedValue();
                        } catch (CalculationException $e) {
                            $formulaValue = $formulaValueCalc = ExcelError::CALC();
                        }
                    }
                    if (isset($attributes['ref'])) {
                        if (Preg::isMatch('/^([A-Z]{1,3})([0-9]{1,7})(:([A-Z]{1,3})([0-9]{1,7}))?$/', (string) $attributes['ref'], $matches)) {
                            $matrixRowSpan = 1;
                            $matrixColSpan = 1;
                            if (isset($matches[3])) {
                                $minRow = (int) $matches[2];
                                $maxRow = (int) $matches[5];
                                $matrixRowSpan = $maxRow - $minRow + 1;
                                $minCol = Coordinate::columnIndexFromString($matches[1]);
                                $maxCol = Coordinate::columnIndexFromString($matches[4]);
                                $matrixColSpan = $maxCol - $minCol + 1;
                            }
                            $objWriter->writeAttribute('table:number-matrix-columns-spanned', "$matrixColSpan");
                            $objWriter->writeAttribute('table:number-matrix-rows-spanned', "$matrixRowSpan");
                        }
                    }
                    $objWriter->writeAttribute('table:formula', $this->formulaConvertor->convertFormula($cell->getValueString()));
                    if (!$this->getParentWriter()->getPreCalculateFormulas()) {
                        // No cached value: the application that opens the file calculates the formula
                        if ($cell->hasHyperlink()) {
                            $this->writeCellText($objWriter, $cell, '');
                        }

                        break;
                    }
                    if (is_bool($formulaValueCalc)) {
                        $objWriter->writeAttribute(
                            'office:value-type',
                            'boolean'
                        );
                        $objWriter->writeAttribute(
                            'office:boolean-value',
                            $formulaValueCalc ? 'true' : 'false'
                        );
                        $this->writeCellText($objWriter, $cell, $formulaValueCalc ? 'TRUE' : 'FALSE');

                        break;
                    }
                    if (ErrorValue::isError($formulaValue)) {
                        $objWriter->writeAttribute(
                            'office:value-type',
                            'string'
                        );
                        $objWriter->writeAttribute(
                            'office:string-value',
                            ''
                        );
                        $objWriter->writeAttribute(
                            'calcext:value-type',
                            'error'
                        );
                        $this->writeCellText($objWriter, $cell, $formulaValue);

                        break;
                    }
                    if (!is_numeric($formulaValue)) {
                        $objWriter->writeAttribute(
                            'office:value-type',
                            'string'
                        );
                        $objWriter->writeAttribute(
                            'office:string-value',
                            Preg::replace(self::INVALID_XML_CHARACTERS, '', $formulaValue)
                        );
                        $this->writeCellText($objWriter, $cell, $formulaValue);

                        break;
                    }
                    // no break
                case DataType::TYPE_NUMERIC:
                    $holdWorksheet = $cell->getWorksheet();
                    $holdSelected = $holdWorksheet->getSelectedCells();
                    $holdSpreadsheet = $holdWorksheet->getParent();
                    $holdActiveSheetIndex = $holdSpreadsheet?->getActiveSheetIndex();
                    $formatted = $cell->getFormattedValue();
                    $type = 'float';
                    $valueType = 'value';
                    $value = $cell->getCalculatedValueString();
                    $numFmt = $cell->getStyle()
                        ->getNumberFormat()
                        ->getFormatCode() ?? '';
                    $holdWorksheet->setSelectedCells($holdSelected);
                    if (isset($holdSpreadsheet, $holdActiveSheetIndex)) {
                        $holdSpreadsheet->setActiveSheetIndex(
                            $holdActiveSheetIndex
                        );
                    }
                    if (Date::isDateTimeFormatCode($numFmt, true)) {
                        $valueCalc = $cell->getCalculatedValueString();
                        if (Preg::isMatch('/[HhSs]/', $numFmt) && !Preg::isMatch('/[YyDd]/', $numFmt)) {
                            $type = 'time';
                            $valueType = 'time-value';
                            if (str_starts_with($valueCalc, '-')) {
                                $absVal = fmod(abs((float) $value), 1.0);
                                $hms = (int) round(86400 * $absVal);
                                $hours = intdiv($hms, 3600);
                                $hms -= $hours * 3600;
                                $minutes = intdiv($hms, 60);
                                $seconds = $hms % 60;
                                $value = sprintf('-PT%02dH%02dM%02dS', $hours, $minutes, $seconds);
                                $formatted = sprintf('-%02d:%02d:%02d', $hours, $minutes, $seconds);
                            } else {
                                $hhmmss = NumberFormat::toFormattedString(
                                    $value,
                                    NumberFormat::FORMAT_DATE_TIME_INTERVAL_HMS
                                );
                                $daysAndHours = 24 * (int) $valueCalc + (int) substr($hhmmss, 0, 2);
                                $value = "PT$daysAndHours"
                                    . 'H'
                                    . substr($hhmmss, 3, 2)
                                    . 'M'
                                    . substr($hhmmss, 6, 2)
                                    . 'S';
                            }
                        } else {
                            $type = 'date';
                            $valueType = 'date-value';
                            $value = NumberFormat::toFormattedString(
                                $value,
                                'yyyy-mm-dd"T"hh:mm:ss'
                            );
                        }
                    } elseif (str_ends_with($numFmt, '%')) {
                        $type = 'percentage';
                    }
                    if ($numFmt === NumberFormat::FORMAT_CURRENCY_EUR || $numFmt === NumberFormat::FORMAT_CURRENCY_EUR_INTEGER) {
                        $objWriter->writeAttribute(
                            'office:value-type',
                            'currency'
                        );
                        $objWriter->writeAttribute(
                            'office:currency',
                            'EUR'
                        );
                        $objWriter->writeAttribute(
                            'office:value',
                            $value
                        );
                    } else {
                        $objWriter->writeAttribute(
                            'office:value-type',
                            $type
                        );
                        $objWriter->writeAttribute(
                            "office:$valueType",
                            $value
                        );
                    }
                    $this->writeCellText($objWriter, $cell, $formatted);

                    break;
                case DataType::TYPE_INLINE:
                    // break intentionally omitted
                case DataType::TYPE_STRING:
                    $objWriter->writeAttribute('office:value-type', 'string');
                    $this->writeCellText($objWriter, $cell, $cell->getValueString());

                    break;
            }

            // Write drawing if it belongs to this cell
            if (isset($drawingsByColumn[$column])) {
                $drawingData = $drawingsByColumn[$column];
                $this->drawingWriter->writeDrawingFrame(
                    $objWriter,
                    $drawingData['drawing'],
                    $drawingData['index'],
                    $sheet->getTitle()
                );
            }

            Comment::write($objWriter, $cell);
            $objWriter->endElement();
            $prevColumn = $column;
        }

        // Write any remaining drawings that don't have cells.
        // I don't know how to trigger the if condition below,
        //   and would prefer to eliminate the code and have
        //   someone raise an issue rather than have them
        //   execute unpredictable code.

        /*
        foreach ($drawingsByColumn as $column => $drawingData) {
            if ($column > $prevColumn) {
                $this->writeCellSpan($objWriter, $column, $prevColumn);
                $objWriter->startElement('table:table-cell');

                $this->drawingWriter->writeDrawingFrame(
                    $objWriter,
                    $drawingData['drawing'],
                    $drawingData['index'],
                    $sheet->getTitle()
                );

                $objWriter->endElement();
                $prevColumn = $column;
            }
        }
        */
    }

    /**
     * Write the text of a cell, as a link when the cell has one.
     */
    private function writeCellText(XMLWriter $objWriter, Cell $cell, string $text): void
    {
        $text = Preg::replace(self::INVALID_XML_CHARACTERS, '', $text);
        // getHyperlink() would add an empty hyperlink to a cell that has none
        $url = $cell->hasHyperlink()
            ? Preg::replace(self::INVALID_XML_CHARACTERS, '', $cell->getHyperlink()->getUrl())
            : '';
        if ($url === '') {
            $objWriter->writeElement('text:p', $text);

            return;
        }
        $objWriter->startElement('text:p');
        $objWriter->startElement('text:a');
        $sheets = 'sheet://';
        $lensheets = strlen($sheets);
        if (substr($url, 0, $lensheets) === $sheets) {
            // ODF separates the sheet from the cell with a dot: #'My Sheet'.A1
            $url = '#' . Preg::replace("/^('(?:[^']|'')*'|[^'!]+)!/", '$1.', substr($url, $lensheets));
        }
        $objWriter->writeAttribute('xlink:href', $url);
        $objWriter->writeAttribute('xlink:type', 'simple');
        $objWriter->text($text);
        $objWriter->endElement(); // text:a
        $objWriter->endElement(); // text:p
    }

    /**
     * Write span.
     */
    private function writeCellSpan(XMLWriter $objWriter, int $curColumn, int $prevColumn): void
    {
        $diff = $curColumn - $prevColumn - 1;
        if (1 === $diff) {
            $objWriter->writeElement('table:table-cell');
        } elseif ($diff > 1) {
            $objWriter->startElement('table:table-cell');
            $objWriter->writeAttribute('table:number-columns-repeated', (string) $diff);
            $objWriter->endElement();
        }
    }

    /** @var array<string, callable> */
    public array $additionalNumberFormats = [];

    /**
     * Write XF cell styles.
     */
    private function writeXfStyles(XMLWriter $writer, Spreadsheet $spreadsheet): void
    {
        $styleWriter = new Style($writer, $this->additionalNumberFormats);

        $sheetCount = $spreadsheet->getSheetCount();
        for ($i = 0; $i < $sheetCount; ++$i) {
            $worksheet = $spreadsheet->getSheet($i);
            $styleWriter->writeTableStyle($worksheet, $i + 1);

            $worksheet->calculateColumnWidths();
            foreach ($worksheet->getColumnDimensions() as $columnDimension) {
                if ($columnDimension->getWidth() !== -1.0) {
                    $styleWriter->writeColumnStyles($columnDimension, $i);
                }
            }
        }
        for ($i = 0; $i < $sheetCount; ++$i) {
            $worksheet = $spreadsheet->getSheet($i);
            $default = $worksheet->getDefaultRowDimension();
            if ($default->getRowHeight() > 0.0) {
                $styleWriter->writeDefaultRowStyle($default, $i);
            }
            foreach ($worksheet->getRowDimensions() as $rowDimension) {
                if ($rowDimension->getRowHeight() > 0.0) {
                    $styleWriter->writeRowStyles($rowDimension, $i);
                }
            }
        }

        foreach ($spreadsheet->getCellXfCollection() as $style) {
            $styleWriter->write($style);
        }
    }

    /**
     * Write attributes for merged cell.
     */
    private function writeCellMerge(XMLWriter $objWriter, Cell $cell): void
    {
        if (!$cell->isMergeRangeValueCell()) {
            return;
        }

        $mergeRange = Coordinate::splitRange((string) $cell->getMergeRange());
        [$startCell, $endCell] = $mergeRange[0];
        $start = Coordinate::coordinateFromString($startCell);
        $end = Coordinate::coordinateFromString($endCell);
        $columnSpan = Coordinate::columnIndexFromString($end[0]) - Coordinate::columnIndexFromString($start[0]) + 1;
        $rowSpan = ((int) $end[1]) - ((int) $start[1]) + 1;

        $objWriter->writeAttribute('table:number-columns-spanned', (string) $columnSpan);
        $objWriter->writeAttribute('table:number-rows-spanned', (string) $rowSpan);
    }
}
