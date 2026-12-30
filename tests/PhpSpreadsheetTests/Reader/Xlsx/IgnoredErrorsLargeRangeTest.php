<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Xlsx;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Shared\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use PHPUnit\Framework\Attributes;
use PHPUnit\Framework\TestCase;
use ZipArchive;

// All tests must run in separate process due to set_time_limit
#[Attributes\RunTestsInSeparateProcesses]
class IgnoredErrorsLargeRangeTest extends TestCase
{
    private const CELLS = ['A1', 'B2', 'C3', 'AA5', 'XFD1048576'];

    private string $file = '';

    protected function tearDown(): void
    {
        if ($this->file !== '') {
            unlink($this->file);
            $this->file = '';
        }
    }

    /** @return array<string, array{string, string[]}> */
    public static function providerRanges(): array
    {
        return [
            'small range' => ['A1:B2', ['A1', 'B2']],
            'whole grid' => ['A1:XFD1048576', self::CELLS],
            'rows beyond grid' => ['B2:XFD9999999', ['B2', 'C3', 'AA5', 'XFD1048576']],
            'only rows beyond grid' => ['A1048577:XFD9999999', []],
            'column bounds' => ['B1:AA1048576', ['B2', 'C3', 'AA5']],
            'two-letter column after Z' => ['B1:Z1048576', ['B2', 'C3']],
            'row bounds' => ['A2:XFD5', ['B2', 'C3', 'AA5']],
            'no existing cell' => ['AB1:XFC1048576', []],
            'one-cell ranges, one without a cell' => ['B2 D4', ['B2']],
            'several ranges' => ['A1:A1048576 B2 C1:C1048576 XFD1:XFD1048576', ['A1', 'B2', 'C3', 'XFD1048576']],
            'overlapping large ranges' => ['C3:XFD1048576 A1:XFD1048576', self::CELLS],
        ];
    }

    /** @param string[] $expected */
    #[Attributes\DataProvider('providerRanges')]
    public function testLargeRange(string $sqref, array $expected): void
    {
        // Without a bound on the work, the larger ranges take hours.
        set_time_limit(20);
        $this->file = self::workbook('<ignoredError sqref="' . $sqref . '" numberStoredAsText="1"/>');
        $reader = new XlsxReader();
        $spreadsheet = $reader->load($this->file);
        $sheet = $spreadsheet->getActiveSheet();
        self::assertCount(count(self::CELLS), $sheet->getCellCollection()->getCoordinates(), 'no cells should be created');
        foreach (self::CELLS as $cell) {
            self::assertSame(
                in_array($cell, $expected, true),
                $sheet->getCell($cell)->getIgnoredErrors()->getNumberStoredAsText(),
                "numberStoredAsText for $cell"
            );
        }
        $spreadsheet->disconnectWorksheets();
    }

    public function testLargeRangeWithoutFlags(): void
    {
        set_time_limit(20);
        $this->file = self::workbook('<ignoredError sqref="A1:XFD1048576"/>');
        $reader = new XlsxReader();
        $spreadsheet = $reader->load($this->file);
        $sheet = $spreadsheet->getActiveSheet();
        self::assertCount(count(self::CELLS), $sheet->getCellCollection()->getCoordinates(), 'no cells should be created');
        foreach (self::CELLS as $cell) {
            self::assertFalse($sheet->getCell($cell)->getIgnoredErrors()->getNumberStoredAsText(), $cell);
        }
        $spreadsheet->disconnectWorksheets();
    }

    public function testInvertedRangeWithoutFlags(): void
    {
        $this->file = self::workbook('<ignoredError sqref="B2:A1"/>');
        $reader = new XlsxReader();
        $this->expectException(ReaderException::class);
        $this->expectExceptionMessage('bad sqref in ignoredErrors');
        $reader->load($this->file);
    }

    /** @return array<string, array{string, string, string[]}> */
    public static function providerUnusualReference(): array
    {
        // The cell written as B2 is stored under another form of address.
        // The walk over the cells must affect the same cells as the walk
        // over the addresses, and must not add any.
        return [
            'leading zero, address walk' => ['B02', 'A1:B2', ['A1']],
            'leading zero, cell walk' => ['B02', 'A1:XFD1048576', ['A1', 'C3', 'AA5', 'XFD1048576']],
            'row 0, address walk' => ['B0', 'A0:B1', ['A1', 'B0']],
            'row 0, cell walk' => ['B0', 'A0:XFD10', ['A1', 'B0', 'C3', 'AA5']],
        ];
    }

    /** @param string[] $expected */
    #[Attributes\DataProvider('providerUnusualReference')]
    public function testUnusualReference(string $reference, string $sqref, array $expected): void
    {
        set_time_limit(20);
        $this->file = self::workbook('<ignoredError sqref="' . $sqref . '" numberStoredAsText="1"/>', $reference);
        $reader = new XlsxReader();
        $spreadsheet = $reader->load($this->file);
        $sheet = $spreadsheet->getActiveSheet();
        $cells = ['A1', $reference, 'C3', 'AA5', 'XFD1048576'];
        self::assertEqualsCanonicalizing($cells, $sheet->getCellCollection()->getCoordinates(), 'no cells should be created');
        foreach ($cells as $cell) {
            self::assertSame(
                in_array($cell, $expected, true),
                $sheet->getCell($cell)->getIgnoredErrors()->getNumberStoredAsText(),
                "numberStoredAsText for $cell"
            );
        }
        $spreadsheet->disconnectWorksheets();
    }

    public function testWorkIsLimited(): void
    {
        set_time_limit(20);
        // 2,005 cells allow 1,000,000 + 16 * 2,005 = 1,032,080 checks.
        // Each whole-sheet range costs one check per cell, so after 514
        // of the 600 ranges of the first element too little is left for
        // another one, and the range of the second element is not applied.
        $ranges = implode(' ', array_fill(0, 600, 'A1:XFD1048576'));
        $this->file = self::workbook(
            '<ignoredError sqref="' . $ranges . '" numberStoredAsText="1"/>'
            . '<ignoredError sqref="A1:XFD1048576" formula="1"/>',
            'B2',
            2000
        );
        $reader = new XlsxReader();
        $spreadsheet = $reader->load($this->file);
        $sheet = $spreadsheet->getActiveSheet();
        self::assertCount(2005, $sheet->getCellCollection()->getCoordinates());
        foreach (['A1', 'XFD1048576', 'D10', 'D2009'] as $cell) {
            $ignoredErrors = $sheet->getCell($cell)->getIgnoredErrors();
            self::assertTrue($ignoredErrors->getNumberStoredAsText(), $cell);
            self::assertFalse($ignoredErrors->getFormula(), $cell);
        }
        $spreadsheet->disconnectWorksheets();
    }

    public function testSmallRangeAfterSkippedRange(): void
    {
        set_time_limit(20);
        // 5 cells allow 1,000,080 checks. After 250,019 ranges of 4 checks
        // each, the whole-sheet range (5 checks) does not fit in the 4
        // which are left, but C3:C4 (2 checks) does.
        $ranges = implode(' ', array_fill(0, 250_019, 'A1:B2'));
        $this->file = self::workbook('<ignoredError sqref="' . $ranges . ' A1:XFD1048576 C3:C4" numberStoredAsText="1"/>');
        $reader = new XlsxReader();
        $spreadsheet = $reader->load($this->file);
        $sheet = $spreadsheet->getActiveSheet();
        foreach (['A1' => true, 'B2' => true, 'C3' => true, 'AA5' => false, 'XFD1048576' => false] as $cell => $expected) {
            self::assertSame($expected, $sheet->getCell($cell)->getIgnoredErrors()->getNumberStoredAsText(), $cell);
        }
        $spreadsheet->disconnectWorksheets();
    }

    public function testInvertedRangeAfterSkippedRange(): void
    {
        set_time_limit(20);
        // 250,020 ranges of 4 checks each use up the 1,000,080 checks.
        // The next range is skipped, and the one after it is still validated.
        $ranges = implode(' ', array_fill(0, 250_020, 'A1:B2'));
        $this->file = self::workbook('<ignoredError sqref="' . $ranges . ' A1:B2 B2:A1" numberStoredAsText="1"/>');
        $reader = new XlsxReader();
        $this->expectException(ReaderException::class);
        $this->expectExceptionMessage('bad sqref in ignoredErrors');
        $reader->load($this->file);
    }

    public function testOneCellRangesAreNotCounted(): void
    {
        set_time_limit(20);
        // The Xlsx writer lists each cell on its own, and a read filter may
        // load only a few of those cells, so one-cell ranges do not use the
        // allowance. Here there are more of them than the 1,000,080 checks
        // which 5 cells allow, and the ranges after them are still applied.
        $ranges = implode(' ', array_fill(0, 1_000_100, 'A1'));
        $this->file = self::workbook('<ignoredError sqref="' . $ranges . ' C3 A1:XFD1048576" numberStoredAsText="1"/>');
        $reader = new XlsxReader();
        $spreadsheet = $reader->load($this->file);
        $sheet = $spreadsheet->getActiveSheet();
        foreach (self::CELLS as $cell) {
            self::assertTrue($sheet->getCell($cell)->getIgnoredErrors()->getNumberStoredAsText(), $cell);
        }
        $spreadsheet->disconnectWorksheets();
    }

    public function testLimitIsPerLoad(): void
    {
        set_time_limit(20);
        // The 2 cells of the first sheet allow 1,000,000 + 16 * 2 checks,
        // which its 500,016 ranges of 2 checks each use up exactly, so the
        // last of them, which sets another flag, is still applied. The second
        // sheet adds 16 checks for each of its 2 cells, enough for 16 of
        // its 30 whole-sheet ranges of 2 checks each, so the range of
        // its last element is not applied.
        $this->file = self::twoSheetWorkbook(
            '<ignoredError sqref="' . implode(' ', array_fill(0, 500_015, 'A1:B2')) . '" numberStoredAsText="1"/>'
            . '<ignoredError sqref="A1:B2" formula="1"/>',
            '<ignoredError sqref="' . implode(' ', array_fill(0, 30, 'A1:XFD1048576')) . '" numberStoredAsText="1"/>'
            . '<ignoredError sqref="A1:XFD1048576" formula="1"/>'
        );
        $reader = new XlsxReader();
        // The allowance starts again for each load.
        for ($load = 1; $load <= 2; ++$load) {
            $spreadsheet = $reader->load($this->file);
            foreach (['A1', 'B2'] as $cell) {
                self::assertTrue($spreadsheet->getSheet(0)->getCell($cell)->getIgnoredErrors()->getFormula(), "load $load first sheet $cell");
            }
            $sheet = $spreadsheet->getSheet(1);
            self::assertCount(2, $sheet->getCellCollection()->getCoordinates());
            foreach (['A1', 'B2'] as $cell) {
                $ignoredErrors = $sheet->getCell($cell)->getIgnoredErrors();
                self::assertTrue($ignoredErrors->getNumberStoredAsText(), "load $load $cell");
                self::assertFalse($ignoredErrors->getFormula(), "load $load $cell");
            }
            $spreadsheet->disconnectWorksheets();
        }
    }

    /**
     * Two sheets with the cells A1 and B2.
     */
    private static function twoSheetWorkbook(string $ignoredErrors1, string $ignoredErrors2): string
    {
        $spreadsheet = new Spreadsheet();
        foreach ([$spreadsheet->getActiveSheet(), $spreadsheet->createSheet()] as $sheet) {
            foreach (['A1', 'B2'] as $cell) {
                $sheet->getCell($cell)->setValueExplicit('1', DataType::TYPE_STRING);
            }
        }
        $file = File::temporaryFilename();
        $writer = new XlsxWriter($spreadsheet);
        $writer->save($file);
        $spreadsheet->disconnectWorksheets();

        $zip = new ZipArchive();
        $zip->open($file);
        foreach ([1 => $ignoredErrors1, 2 => $ignoredErrors2] as $number => $ignoredErrors) {
            $part = "xl/worksheets/sheet$number.xml";
            $xml = (string) $zip->getFromName($part);
            self::assertStringNotContainsString('<ignoredErrors>', $xml);
            $zip->addFromString($part, str_replace('</worksheet>', "<ignoredErrors>$ignoredErrors</ignoredErrors></worksheet>", $xml));
        }
        $zip->close();

        return $file;
    }

    private static function workbook(string $ignoredError, string $referenceB2 = 'B2', int $extraCells = 0): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        foreach (self::CELLS as $cell) {
            $sheet->getCell($cell)->setValueExplicit('1', DataType::TYPE_STRING);
        }
        for ($row = 10; $row < 10 + $extraCells; ++$row) {
            $sheet->getCell("D$row")->setValueExplicit('1', DataType::TYPE_STRING);
        }
        // Writer emits an ignoredErrors element for this cell,
        // which is then replaced by the element under test.
        $sheet->getCell('A1')->getIgnoredErrors()->setNumberStoredAsText(true);
        $file = File::temporaryFilename();
        $writer = new XlsxWriter($spreadsheet);
        $writer->save($file);
        $spreadsheet->disconnectWorksheets();

        $part = 'xl/worksheets/sheet1.xml';
        $from = '<ignoredError sqref="A1" numberStoredAsText="1"/>';
        $zip = new ZipArchive();
        $zip->open($file);
        $xml = (string) $zip->getFromName($part);
        self::assertStringContainsString($from, $xml);
        $xml = str_replace($from, $ignoredError, $xml);
        if ($referenceB2 !== 'B2') {
            self::assertStringContainsString('<c r="B2"', $xml);
            $xml = str_replace('<c r="B2"', '<c r="' . $referenceB2 . '"', $xml);
        }
        $zip->addFromString($part, $xml);
        $zip->close();

        return $file;
    }
}
