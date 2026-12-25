<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Xlsx;

use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use SimpleXMLElement;

/**
 * Because this overrides loadSheetData, worksheets are parsed as a whole.
 */
class WholeSheetReader extends Xlsx
{
    public int $cellsInDocument = 0;

    protected function loadSheetData(
        ?SimpleXMLElement $xmlSheetNS,
        string $filename,
        string $dir,
        array $richData,
        Worksheet $docSheet,
        array $sharedStrings,
        array $styles,
        array $extraParameters = [],
    ): void {
        foreach ($xmlSheetNS->sheetData->row ?? [] as $row) {
            $this->cellsInDocument += count($row->c);
        }
        parent::loadSheetData($xmlSheetNS, $filename, $dir, $richData, $docSheet, $sharedStrings, $styles, $extraParameters);
    }
}
