<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Xls;

use PhpOffice\PhpSpreadsheet\Reader\Xls as XlsReader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls as XlsWriter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HyperlinkRangeTest extends TestCase
{
    private const URL = 'https://www.example.com/';

    private string $file = '';

    protected function tearDown(): void
    {
        if ($this->file !== '') {
            unlink($this->file);
            $this->file = '';
        }
    }

    public function testWholeSheetRangeLinksOnlyFirstCell(): void
    {
        $spreadsheet = (new XlsReader())->load($this->fixture(65535, 255));
        $sheet = $spreadsheet->getActiveSheet();

        self::assertCount(1, $sheet->getHyperlinkCollection());
        self::assertSame(self::URL, $sheet->getHyperlink('A1')->getUrl());
        self::assertSame(['A1'], $sheet->getCellCollection()->getCoordinates());
        $spreadsheet->disconnectWorksheets();
    }

    public function testRangeOverBudgetLinksOnlyFirstCell(): void
    {
        $spreadsheet = (new XlsReader())->load($this->fixture(2999, 0));
        $sheet = $spreadsheet->getActiveSheet();

        self::assertCount(1, $sheet->getHyperlinkCollection());
        self::assertSame(self::URL, $sheet->getHyperlink('A1')->getUrl());
        $spreadsheet->disconnectWorksheets();
    }

    public function testSmallRangeIsExpanded(): void
    {
        $spreadsheet = (new XlsReader())->load($this->fixture(2, 2));
        $hyperlinks = $spreadsheet->getActiveSheet()->getHyperlinkCollection();

        self::assertCount(9, $hyperlinks);
        foreach (['A1', 'B1', 'C1', 'A2', 'B2', 'C2', 'A3', 'B3', 'C3'] as $coordinate) {
            self::assertArrayHasKey($coordinate, $hyperlinks);
            self::assertSame(self::URL, $hyperlinks[$coordinate]->getUrl());
        }
        $spreadsheet->disconnectWorksheets();
    }

    /** @return array<string, array{int, int}> */
    public static function budgetBoundary(): array
    {
        return [
            'at budget' => [2499, 2500],
            'one over budget' => [2500, 1],
        ];
    }

    #[DataProvider('budgetBoundary')]
    public function testBudgetBoundary(int $lastRow, int $expectedCount): void
    {
        $spreadsheet = (new XlsReader())->load($this->fixture($lastRow, 0));

        self::assertCount($expectedCount, $spreadsheet->getActiveSheet()->getHyperlinkCollection());
        $spreadsheet->disconnectWorksheets();
    }

    public function testBudgetIsSharedBySheetsAndResetForEachLoad(): void
    {
        $file = $this->fixture(1999, 0, 2);
        $reader = new XlsReader();
        for ($load = 1; $load <= 2; ++$load) {
            $spreadsheet = $reader->load($file);
            self::assertCount(2000, $spreadsheet->getSheet(0)->getHyperlinkCollection(), "load $load sheet 1");
            self::assertCount(1, $spreadsheet->getSheet(1)->getHyperlinkCollection(), "load $load sheet 2");
            self::assertTrue($spreadsheet->getSheet(1)->hyperlinkExists('A1'), "load $load sheet 2");
            $spreadsheet->disconnectWorksheets();
        }
    }

    /**
     * Write a file with a hyperlink in A1 of each sheet, then widen the cell range
     * of each HLINK record to rows 0 to $lastRow and columns 0 to $lastColumn.
     */
    private function fixture(int $lastRow, int $lastColumn, int $sheetCount = 1): string
    {
        $spreadsheet = new Spreadsheet();
        for ($sheetNumber = 1; $sheetNumber <= $sheetCount; ++$sheetNumber) {
            $sheet = ($sheetNumber === 1) ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
            $sheet->setCellValue('A1', 'link');
            $sheet->getCell('A1')->getHyperlink()->setUrl(self::URL);
        }
        $file = tempnam(sys_get_temp_dir(), 'xls-hyperlink-');
        self::assertNotFalse($file);
        $this->file = $file;
        (new XlsWriter($spreadsheet))->save($file);
        $spreadsheet->disconnectWorksheets();

        $data = (string) file_get_contents($file);
        // HLINK record: identifier 0x01B8, length, cell range A1:A1, StdLink GUID
        $stdLink = (string) hex2bin('D0C9EA79F9BACE118C8200AA004BA90B');
        $found = 0;
        $position = 0;
        while (($position = strpos($data, pack('vvvv', 0, 0, 0, 0) . $stdLink, $position)) !== false) {
            self::assertSame(pack('v', 0x01B8), substr($data, $position - 4, 2));
            $data = substr_replace($data, pack('vvvv', 0, $lastRow, 0, $lastColumn), $position, 8);
            ++$found;
            ++$position;
        }
        self::assertSame($sheetCount, $found);
        file_put_contents($file, $data);

        return $file;
    }
}
