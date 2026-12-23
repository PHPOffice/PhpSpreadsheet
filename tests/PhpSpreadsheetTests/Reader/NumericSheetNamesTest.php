<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader;

use PhpOffice\PhpSpreadsheet\Reader\IReader;
use PhpOffice\PhpSpreadsheet\Reader\Xml;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheetTests\Functional\AbstractFunctional;
use PHPUnit\Framework\Attributes\DataProvider;

class NumericSheetNamesTest extends AbstractFunctional
{
    private const SHEET_NAMES = ['1.1', '1.10', '0', '2024'];

    /** @param list<int|string> $sheetList */
    #[DataProvider('formatProvider')]
    public function testLoadSheetsOnly(string $format, array $sheetList): void
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);
        foreach (self::SHEET_NAMES as $name) {
            $spreadsheet->createSheet()->setTitle($name)->setCellValue('A1', $name);
        }
        $reloaded = $this->writeAndReload(
            $spreadsheet,
            $format,
            function (IReader $reader) use ($sheetList): void {
                $reader->setLoadSheetsOnly($sheetList); // @phpstan-ignore argument.type (integers were accepted before)
            }
        );
        $spreadsheet->disconnectWorksheets();
        self::assertSame(array_map('strval', $sheetList), $reloaded->getSheetNames());
        $reloaded->disconnectWorksheets();
    }

    public static function formatProvider(): array
    {
        return [
            'Xlsx' => ['Xlsx', ['1.1']],
            'Xls' => ['Xls', ['1.1']],
            'Ods' => ['Ods', ['1.1']],
            'Xlsx integer name' => ['Xlsx', [2024]],
            'Xls integer name' => ['Xls', [2024]],
            'Ods integer name' => ['Ods', [2024]],
        ];
    }

    public function testLoadSheetsOnlyXml(): void
    {
        $xmldata = '<?xml version="1.0"?><?mso-application progid="Excel.Sheet"?>'
            . '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">';
        foreach (self::SHEET_NAMES as $name) {
            $xmldata .= "<Worksheet ss:Name=\"$name\"><Table/></Worksheet>";
        }
        $xmldata .= '</Workbook>';
        $reader = new Xml();
        $reader->setLoadSheetsOnly('1.10');
        $spreadsheet = $reader->loadSpreadsheetFromString($xmldata);
        self::assertSame(['1.10'], $spreadsheet->getSheetNames());
        $spreadsheet->disconnectWorksheets();
    }
}
