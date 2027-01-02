<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Writer\Xls;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Writer\Xls as XlsWriter;
use PhpOffice\PhpSpreadsheetTests\Functional\AbstractFunctional;
use PHPUnit\Framework\Attributes\DataProvider;

class AutoFilterTest extends AbstractFunctional
{
    public function testSaveDoesNotChangeWorksheet(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([['Name', 'Amount'], ['a', 1], ['b', 2]]);
        // C1 is empty
        $sheet->setAutoFilter('A1:C3');

        $this->writeAndReload($spreadsheet, 'Xls')->disconnectWorksheets();

        self::assertCount(0, $sheet->getDrawingCollection());
        self::assertFalse($sheet->cellExists('C1'));
        $spreadsheet->disconnectWorksheets();
    }

    #[DataProvider('providerFormats')]
    public function testSaveAgainAfterXls(string $format): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([['Name', 'Amount'], ['a', 1], ['b', 2]]);
        $sheet->setAutoFilter('A1:B3');
        $drawing = new Drawing();
        $drawing->setPath('samples/images/PhpSpreadsheet_logo.png');
        $drawing->setWorksheet($spreadsheet->createSheet());

        $this->writeAndReload($spreadsheet, 'Xls')->disconnectWorksheets();
        $reloadedSpreadsheet = $this->writeAndReload($spreadsheet, $format);
        $spreadsheet->disconnectWorksheets();

        self::assertCount(0, $reloadedSpreadsheet->getSheet(0)->getDrawingCollection());
        self::assertCount(1, $reloadedSpreadsheet->getSheet(1)->getDrawingCollection());
        $reloadedSpreadsheet->disconnectWorksheets();
    }

    /** @return array<array{string}> */
    public static function providerFormats(): array
    {
        return [['Xls'], ['Ods']];
    }

    public function testDropdownsAreCounted(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([['Name', 'Amount'], ['a', 1], ['b', 2]]);
        $sheet->setAutoFilter('A1:B3');
        $writer = new XlsWriter($spreadsheet);

        // maximum shape id, identifier clusters + 1, shapes (2 dropdowns and the group shape), sheets with shapes
        $expected = pack('VVVV', (1 << 10 | 2) + 1, 2, 3, 1);
        foreach (['first', 'second'] as $save) {
            ob_start();
            $writer->save('php://output');
            self::assertSame(1, substr_count((string) ob_get_clean(), $expected), "$save save");
        }
        $spreadsheet->disconnectWorksheets();
    }
}
