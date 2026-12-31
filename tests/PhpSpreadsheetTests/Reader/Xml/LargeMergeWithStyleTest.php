<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Xml;

use PhpOffice\PhpSpreadsheet\Reader\Xml as XmlReader;
use PHPUnit\Framework\Attributes;
use PHPUnit\Framework\TestCase;

// All tests must run in separate process due to ini_set
#[Attributes\RunTestsInSeparateProcesses]
class LargeMergeWithStyleTest extends TestCase
{
    protected function setUp(): void
    {
        ini_set('memory_limit', '256M');
        // without a limit on styled cells, a whole-column range is scanned column by column
        set_time_limit(60);
    }

    private static function workbook(string $rows): string
    {
        return <<<EOF
            <?xml version="1.0"?>
            <?mso-application progid="Excel.Sheet"?>
            <Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"
             xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">
             <Styles>
              <Style ss:ID="s1"><Font ss:Bold="1"/></Style>
             </Styles>
             <Worksheet ss:Name="Sheet1">
              <Table>
               $rows
              </Table>
             </Worksheet>
            </Workbook>
            EOF;
    }

    public function testLargeMergeWithStyle(): void
    {
        $xml = self::workbook(
            '<Row><Cell ss:MergeAcross="1" ss:MergeDown="1" ss:StyleID="s1"><Data ss:Type="String">small</Data></Cell></Row>'
            . '<Row ss:Index="4"><Cell ss:Index="2" ss:MergeAcross="16382" ss:MergeDown="1048571" ss:StyleID="s1"><Data ss:Type="String">large</Data></Cell></Row>'
        );
        $reader = new XmlReader();
        $spreadsheet = $reader->loadSpreadsheetFromString($xml);
        $sheet = $spreadsheet->getActiveSheet();
        self::assertSame(['A1:B2', 'B4:XFD1048575'], array_values($sheet->getMergeCells()));
        self::assertTrue($sheet->getStyle('B2')->getFont()->getBold(), 'style applied to small merge range');
        self::assertTrue($sheet->getStyle('B4')->getFont()->getBold(), 'style applied to first cell in large merge range');
        self::assertFalse($sheet->cellExists('C4'), 'merge range too large - style not applied to range');
        self::assertCount(5, $sheet->getCellCollection()->getCoordinates());
        $spreadsheet->disconnectWorksheets();
    }

    public function testCumulativeLimitResetForEachLoad(): void
    {
        $xml = self::workbook(
            '<Row><Cell ss:MergeAcross="49" ss:MergeDown="39" ss:StyleID="s1"><Data ss:Type="String">2000 cells</Data></Cell></Row>'
            . '<Row ss:Index="42"><Cell ss:MergeAcross="9" ss:MergeDown="59" ss:StyleID="s1"><Data ss:Type="String">600 cells</Data></Cell></Row>'
        );
        $reader = new XmlReader();
        for ($i = 0; $i < 2; ++$i) {
            $spreadsheet = $reader->loadSpreadsheetFromString($xml);
            $sheet = $spreadsheet->getActiveSheet();
            self::assertSame(['A1:AX40', 'A42:J101'], array_values($sheet->getMergeCells()));
            self::assertTrue($sheet->getStyle('AX40')->getFont()->getBold(), "first merge within limit, load $i");
            self::assertTrue($sheet->getStyle('A42')->getFont()->getBold(), "first cell of second merge, load $i");
            self::assertFalse($sheet->cellExists('J101'), "second merge exceeds cumulative limit, load $i");
            $spreadsheet->disconnectWorksheets();
        }
    }

    public function testWholeColumnMergeWithStyle(): void
    {
        $xml = self::workbook(
            '<Row ss:Index="1048576"><Cell ss:Index="16384"><Data ss:Type="String">far</Data></Cell></Row>'
            . '<Row ss:Index="1"><Cell ss:Index="2" ss:MergeAcross="16382" ss:MergeDown="1048575" ss:StyleID="s1"><Data ss:Type="String">x</Data></Cell></Row>'
        );
        $reader = new XmlReader();
        $spreadsheet = $reader->loadSpreadsheetFromString($xml);
        $sheet = $spreadsheet->getActiveSheet();
        self::assertSame(['B1:XFD1048576'], array_values($sheet->getMergeCells()));
        self::assertTrue($sheet->getStyle('B1')->getFont()->getBold());
        self::assertCount(2, $sheet->getCellCollection()->getCoordinates());
        $spreadsheet->disconnectWorksheets();
    }
}
