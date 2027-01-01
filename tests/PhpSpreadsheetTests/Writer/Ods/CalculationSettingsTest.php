<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Writer\Ods;

use DOMDocument;
use DOMElement;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Ods;
use PhpOffice\PhpSpreadsheet\Writer\Ods\Content;
use PHPUnit\Framework\TestCase;

class CalculationSettingsTest extends TestCase
{
    public function testFormulasUseWildcardsAsInExcel(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', '=VLOOKUP("app*",B1:C9,2,FALSE)');

        $dom = new DOMDocument();
        $dom->loadXML((new Content(new Ods($spreadsheet)))->write());
        $spreadsheet->disconnectWorksheets();

        $settings = $dom->getElementsByTagName('calculation-settings')->item(0);
        self::assertInstanceOf(DOMElement::class, $settings);
        self::assertSame('false', $settings->getAttribute('table:use-regular-expressions'));
        self::assertSame('true', $settings->getAttribute('table:use-wildcards'));
    }
}
