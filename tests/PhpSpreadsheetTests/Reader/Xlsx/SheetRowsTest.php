<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Xlsx;

use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx\Namespaces;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx\SheetRows;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Shared\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZipArchive;

class SheetRowsTest extends TestCase
{
    private const NS = Namespaces::MAIN;

    private string $filename = '';

    protected function tearDown(): void
    {
        if ($this->filename !== '') {
            unlink($this->filename);
            $this->filename = '';
        }
    }

    private function createFile(string $sheetXml): void
    {
        $spreadsheet = new Spreadsheet();
        $this->filename = File::temporaryFilename();
        (new XlsxWriter($spreadsheet))->save($this->filename);
        $spreadsheet->disconnectWorksheets();
        $zip = new ZipArchive();
        self::assertTrue($zip->open($this->filename));
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();
    }

    /** @return array{merge: mixed[], cells: array<string, mixed[]>, rows: mixed[], columns: mixed[]} */
    private static function describe(Spreadsheet $spreadsheet): array
    {
        $sheet = $spreadsheet->getActiveSheet();
        $result = ['merge' => $sheet->getMergeCells(), 'cells' => [], 'rows' => [], 'columns' => []];
        foreach ($sheet->getCoordinates() as $coordinate) {
            $cell = $sheet->getCell($coordinate);
            $value = $cell->getValue();
            $value = ($value instanceof RichText) ? ['rich text', $value->getPlainText()] : $value;
            $result['cells'][$coordinate] = [$value, $cell->getDataType(), $cell->getOldCalculatedValue(), $cell->getXfIndex(), $cell->getFormulaAttributes()];
        }
        foreach ($sheet->getRowDimensions() as $row => $dimension) {
            $result['rows'][$row] = [$dimension->getRowHeight(), $dimension->getVisible(), $dimension->getOutlineLevel(), $dimension->getCollapsed(), $dimension->getXfIndex()];
        }
        foreach ($sheet->getColumnDimensions() as $column => $dimension) {
            $result['columns'][$column] = [$dimension->getWidth(), $dimension->getVisible()];
        }
        $spreadsheet->disconnectWorksheets();

        return $result;
    }

    private static function sheet(string $rows, string $prefix = ''): string
    {
        $xmlns = ($prefix === '') ? 'xmlns' : ('xmlns:' . rtrim($prefix, ':'));
        $xml = "<worksheet><cols><col min=\"1\" max=\"2\" width=\"20\"/><col min=\"3\" max=\"3\" width=\"9\" hidden=\"1\"/></cols><sheetData>$rows</sheetData><mergeCells><mergeCell ref=\"E1:F1\"/></mergeCells></worksheet>";
        $xml = (string) preg_replace('~<(/?)~', "<\$1$prefix", $xml);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . str_replace("<{$prefix}worksheet>", "<{$prefix}worksheet $xmlns=\"" . self::NS . '">', $xml);
    }

    /** Large enough to need several batches. */
    private static function manyRows(): string
    {
        $rows = '<row r="1" ht="30" customHeight="1"><c r="A1"><v>1</v></c><c r="B1"><f t="shared" ref="B1:B6000" si="0">A1*2</f><v>2</v></c></row>';
        for ($row = 2; $row <= 6000; ++$row) {
            $attributes = match ($row % 1000) {
                0 => ' hidden="1"',
                1 => ' outlineLevel="1" collapsed="1"',
                default => '',
            };
            $value = 2 * $row;
            $rows .= "<row r=\"$row\"$attributes><c r=\"A$row\"><v>$row</v></c><c r=\"B$row\"><f t=\"shared\" si=\"0\"/><v>$value</v></c><c r=\"D$row\" t=\"inlineStr\"><is><t>é &amp; &lt;row&gt; $row</t></is></c></row>";
        }

        return $rows;
    }

    /** @return array<string, array{string, bool}> */
    public static function providerSheets(): array
    {
        return [
            'several batches' => [self::sheet(self::manyRows()), true],
            'several batches, prefixed' => [self::sheet(self::manyRows(), 'x:'), true],
            'no coordinates' => [self::sheet('<row/><row ht="20"/><row><c><v>1</v></c><c><v>2</v></c></row> <row hidden="1"><c><v>3</v></c></row>'), true],
            'rows out of sequence' => [self::sheet('<row r="9" ht="20"><c r="A9"><v>9</v></c></row><row ht="25"/><row r="2" s="0"><c r="B2" t="b"><v>1</v></c></row>'), true],
            'new lines within tags' => [self::sheet("\n<row\n r='3'\n ht='21' >\n<c r='A3'><v>7</v></c>\n</row >\n"), true],
            'page breaks' => [str_replace('</worksheet>', '<rowBreaks count="1"><brk id="1" man="1"/></rowBreaks></worksheet>', self::sheet('<row r="1"><c r="A1"><v>1</v></c></row><row r="2"><c r="A2"><v>2</v></c></row>')), true],
            'no rows' => [self::sheet(''), false],
            'comment' => [self::sheet('<row r="1"><!-- </row> --><c r="A1"><v>1</v></c></row>'), false],
            'CDATA' => [self::sheet('<row r="1"><c r="A1" t="inlineStr"><is><t><![CDATA[</row>]]></t></is></c></row>'), false],
            'processing instruction' => [self::sheet('<row r="1"><?x </row> ?><c r="A1"><v>1</v></c></row>'), false],
            'nested element named row' => [self::sheet('<row r="1"><c r="A1"><v>1</v></c><extLst><ext><row></row></ext></extLst></row>'), false],
        ];
    }

    #[DataProvider('providerSheets')]
    public function testSameAsWholeSheet(string $xml, bool $expectSplit): void
    {
        $rows = SheetRows::create($xml, self::NS, 0, false);
        self::assertSame($expectSplit, $rows !== null);
        $this->createFile($xml);
        $filter = new class () implements IReadFilter {
            public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
            {
                return $columnAddress !== 'A' && $row !== 1 && $row < 5500;
            }
        };
        $configurations = [
            fn (Xlsx $reader) => $reader,
            fn (Xlsx $reader) => $reader->setReadDataOnly(true),
            fn (Xlsx $reader) => $reader->setIgnoreRowsWithNoCells(true),
            fn (Xlsx $reader) => $reader->setReadFilter($filter),
            fn (Xlsx $reader) => $reader->setReadFilter($filter)->setReadDataOnly(true),
        ];
        foreach ($configurations as $key => $configure) {
            $expected = self::describe($configure(new WholeSheetReader())->load($this->filename));
            $actual = self::describe($configure(new Xlsx())->load($this->filename));
            if ($key === 0) {
                self::assertCount(3, $expected['columns']);
            }
            // Not assertSame for everything, because it is very slow to show differences in large arrays
            foreach ($expected['cells'] as $coordinate => $cell) {
                if ($cell !== ($actual['cells'][$coordinate] ?? null)) {
                    self::assertSame($cell, $actual['cells'][$coordinate] ?? null, "configuration $key cell $coordinate");
                }
            }
            self::assertTrue($expected === $actual, "configuration $key");
        }
    }

    public function testBatches(): void
    {
        $rows = SheetRows::create(self::sheet(self::manyRows()), self::NS, 0, false);
        self::assertNotNull($rows);
        self::assertStringNotContainsString('<v>', $rows->getOutline());
        $numbers = [];
        $first = null;
        foreach ($rows->getRows() as $row) {
            $first ??= $row;
            $numbers[] = (int) ($row->attributes()['r'] ?? 0);
        }
        self::assertTrue(range(1, 6000) === $numbers, 'every row once, in order');
        self::assertNotNull($first);
        $rowsInFirstBatch = count($first->xpath('/*/*/*') ?: []);
        self::assertGreaterThan(1, $rowsInFirstBatch);
        self::assertLessThan(6000, $rowsInFirstBatch);
    }

    /** @return array<string, array{string}> */
    public static function providerNotSplit(): array
    {
        $row = '<row r="1"><c r="A1"><v>1</v></c></row>';

        return [
            'empty' => [''],
            'not xml' => ['abc'],
            'truncated' => [substr(self::sheet($row), 0, -5)],
            'error after rows' => [str_replace('</mergeCells>', '', self::sheet($row))],
            'error within row' => [self::sheet('<row r="1"><c r="A1"><v>1</c></row>')],
            'undeclared prefix' => [self::sheet('<row r="1" y:z="1"><c r="A1"><v>1</v></c></row>')],
            'other namespace' => [str_replace(self::NS, 'http://example.com', self::sheet($row))],
        ];
    }

    #[DataProvider('providerNotSplit')]
    public function testNotSplit(string $xml): void
    {
        $previous = libxml_use_internal_errors(false);

        try {
            self::assertNull(SheetRows::create($xml, self::NS, 0, false));
            self::assertFalse(libxml_use_internal_errors(false));
            self::assertSame([], libxml_get_errors());
        } finally {
            libxml_use_internal_errors($previous);
        }
    }

    public function testOverriddenLoadSheetDataSeesCells(): void
    {
        $this->createFile(self::sheet('<row r="1"><c r="A1"><v>1</v></c><c r="B1"><v>2</v></c></row>'));
        $reader = new WholeSheetReader();
        $spreadsheet = $reader->load($this->filename);
        self::assertSame(2, $reader->cellsInDocument);
        self::assertSame(2, $spreadsheet->getActiveSheet()->getCell('B1')->getValue());
        $spreadsheet->disconnectWorksheets();
    }
}
