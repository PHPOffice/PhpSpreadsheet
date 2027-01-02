<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Gnumeric;

use PhpOffice\PhpSpreadsheet\Reader\Gnumeric;
use PhpOffice\PhpSpreadsheet\Shared\File;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\Attributes;
use PHPUnit\Framework\TestCase;

// All tests must run in separate process due to ini_set
#[Attributes\RunTestsInSeparateProcesses]
class LargeStyleRegionTest extends TestCase
{
    private string $tempFile = '';

    protected function setUp(): void
    {
        ini_set('memory_limit', '256M');
        // without a limit on styled cells, a full-sheet region is scanned column by column
        set_time_limit(60);
    }

    protected function tearDown(): void
    {
        if ($this->tempFile !== '') {
            unlink($this->tempFile);
            $this->tempFile = '';
        }
    }

    private static function fillColor(Worksheet $sheet, string $cell): string
    {
        return $sheet->getStyle($cell)->getFill()->getStartColor()->getRgb();
    }

    public function testLargeStyleRegion(): void
    {
        $filename = 'tests/data/Reader/Gnumeric/largestyleregion.gnumeric';
        $reader = new Gnumeric();
        $spreadsheet = $reader->load($filename);
        $sheet = $spreadsheet->getActiveSheet();
        self::assertTrue($sheet->cellExists('B3'), 'small region applied to every cell');
        self::assertSame('FF0000', self::fillColor($sheet, 'B3'));
        self::assertTrue($sheet->cellExists('E3'), 'small region applied to every cell');
        self::assertSame('0000FF', self::fillColor($sheet, 'E3'));

        self::assertSame('00FF00', self::fillColor($sheet, 'C5'), 'large region still styles cells with data');
        self::assertSame('yyyy-mm-dd', $sheet->getStyle('C5')->getNumberFormat()->getFormatCode());
        self::assertSame('far', $sheet->getCell('XFD1048576')->getValue());
        self::assertSame('00FF00', self::fillColor($sheet, 'XFD1048576'));
        self::assertFalse($sheet->cellExists('D6'), 'large region not applied to empty cells');
        self::assertCount(14, $sheet->getCellCollection()->getCoordinates());
        $spreadsheet->disconnectWorksheets();
    }

    public function testCumulativeLimitResetForEachLoad(): void
    {
        $filename = 'tests/data/Reader/Gnumeric/largestyleregion.gnumeric';
        $reader = new class () extends Gnumeric {
            protected int $maxStyleRegionCells = 10;
        };
        for ($i = 0; $i < 2; ++$i) {
            $spreadsheet = $reader->load($filename);
            $sheet = $spreadsheet->getActiveSheet();
            self::assertTrue($sheet->cellExists('B3'), "first region within limit, load $i");
            self::assertSame('FF0000', self::fillColor($sheet, 'B3'));
            self::assertSame('0000FF', self::fillColor($sheet, 'D1'), "existing cell in second region, load $i");
            self::assertFalse($sheet->cellExists('E3'), "second region exceeds cumulative limit, load $i");
            self::assertSame('yyyy-mm-dd', $sheet->getStyle('C5')->getNumberFormat()->getFormatCode());
            self::assertCount(9, $sheet->getCellCollection()->getCoordinates());
            $spreadsheet->disconnectWorksheets();
        }
    }

    public function testExistingCellsStyledAsWithinLimit(): void
    {
        $filename = 'samples/templates/GnumericTest.gnumeric';
        $reader = new Gnumeric();
        $spreadsheet = $reader->load($filename);
        $readerNoLimit = new class () extends Gnumeric {
            protected int $maxStyleRegionCells = 0;
        };
        $spreadsheetNoLimit = $readerNoLimit->load($filename);
        $count = 0;
        foreach ($spreadsheetNoLimit->getAllSheets() as $sheetNoLimit) {
            $sheet = $spreadsheet->getSheetByNameOrThrow($sheetNoLimit->getTitle());
            foreach ($sheetNoLimit->getCellCollection()->getCoordinates() as $coordinate) {
                self::assertSame(
                    $sheet->getStyle($coordinate)->getHashCode(),
                    $sheetNoLimit->getStyle($coordinate)->getHashCode(),
                    "style of {$sheetNoLimit->getTitle()}!$coordinate"
                );
                ++$count;
            }
        }
        self::assertSame(230, $count);
        $spreadsheet->disconnectWorksheets();
        $spreadsheetNoLimit->disconnectWorksheets();
    }

    public function testFullSheetStyleRegion(): void
    {
        $filename = 'tests/data/Reader/Gnumeric/fullsheetstyleregion.gnumeric';
        $reader = new Gnumeric();
        $spreadsheet = $reader->load($filename);
        $sheet = $spreadsheet->getActiveSheet();
        self::assertSame('00FF00', self::fillColor($sheet, 'A1'));
        self::assertSame('00FF00', self::fillColor($sheet, 'XFD1048576'));
        self::assertCount(2, $sheet->getCellCollection()->getCoordinates());
        $spreadsheet->disconnectWorksheets();
    }

    public function testManyOverlappingStyleRegions(): void
    {
        // 300 full-sheet regions over 10,001 existing cells. Each region is applied
        // to the existing cells only; after 99 regions (99 x 10,001 cells visited)
        // the limit on visited cells is reached and later regions are not applied.
        $regions = '';
        for ($region = 0; $region < 300; ++$region) {
            $regions .= '<gnm:StyleRegion startCol="0" startRow="0" endCol="16383" endRow="1048575">'
                . sprintf('<gnm:Style Shade="1" Fore="0:0:0" Back="0:%02X00:%02X00" PatternColor="0:0:0" Format="General"/>', $region % 256, intdiv($region, 256))
                . '</gnm:StyleRegion>';
        }
        $cells = '';
        for ($row = 0; $row < 10000; ++$row) {
            $cells .= '<gnm:Cell Row="' . $row . '" Col="0" ValueType="40">' . $row . '</gnm:Cell>';
        }
        $cells .= '<gnm:Cell Row="1048575" Col="16383" ValueType="60">far</gnm:Cell>';
        $this->tempFile = File::temporaryFilename();
        file_put_contents(
            $this->tempFile,
            '<?xml version="1.0" encoding="UTF-8"?>'
            . '<gnm:Workbook xmlns:gnm="http://www.gnumeric.org/v10.dtd">'
            . '<gnm:SheetNameIndex><gnm:SheetName>Sheet1</gnm:SheetName></gnm:SheetNameIndex>'
            . '<gnm:Sheets><gnm:Sheet><gnm:Name>Sheet1</gnm:Name>'
            . '<gnm:Styles>' . $regions . '</gnm:Styles>'
            . '<gnm:Cells>' . $cells . '</gnm:Cells>'
            . '</gnm:Sheet></gnm:Sheets></gnm:Workbook>'
        );
        $reader = new Gnumeric();
        $spreadsheet = $reader->load($this->tempFile);
        $sheet = $spreadsheet->getActiveSheet();
        self::assertSame('006200', self::fillColor($sheet, 'A1'), 'last region within limit on visited cells');
        self::assertSame('006200', self::fillColor($sheet, 'A10000'));
        self::assertSame('006200', self::fillColor($sheet, 'XFD1048576'));
        self::assertCount(10001, $sheet->getCellCollection()->getCoordinates());
        $spreadsheet->disconnectWorksheets();
    }
}
