<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Xlsx;

use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZipArchive;

class HyperlinkRangeTest extends TestCase
{
    private const EXTERNAL_URL = 'https://www.example.com/';

    /** @var list<string> */
    private array $files = [];

    protected function tearDown(): void
    {
        foreach ($this->files as $file) {
            unlink($file);
        }
    }

    /** @return array<string, array{string, string, string}> */
    public static function hugeRanges(): array
    {
        return [
            'whole sheet, internal location' => ['A1:XFD1048576', '<hyperlink ref="A1:XFD1048576" location="Sheet1!B2"/>', 'sheet://Sheet1!B2'],
            'whole sheet, external r:id' => ['A1:XFD1048576', '<hyperlink ref="A1:XFD1048576" r:id="rIdLink"/>', self::EXTERNAL_URL],
            'whole column' => ['A1:A1048576', '<hyperlink ref="A1:A1048576" r:id="rIdLink"/>', self::EXTERNAL_URL],
            'whole row' => ['A1:XFD1', '<hyperlink ref="A1:XFD1" location="Sheet1!B2"/>', 'sheet://Sheet1!B2'],
            'union of ranges' => ['A1:XFD1048576,A1:XFD1048576', '<hyperlink ref="A1:XFD1048576,A1:XFD1048576" location="Sheet1!B2"/>', 'sheet://Sheet1!B2'],
            'sheet-qualified ref' => ['Sheet1!A1:XFD1048576', '<hyperlink ref="Sheet1!A1:XFD1048576" location="Sheet1!B2"/>', 'sheet://Sheet1!B2'],
            'absolute ref' => ['$A$1:$XFD$1048576', '<hyperlink ref="$A$1:$XFD$1048576" location="Sheet1!B2"/>', 'sheet://Sheet1!B2'],
            'column-only ref' => ['A:A', '<hyperlink ref="A:A" location="Sheet1!B2"/>', 'sheet://Sheet1!B2'],
        ];
    }

    #[DataProvider('hugeRanges')]
    public function testHugeRangeLinksOnlyFirstCell(string $ref, string $hyperlink, string $expectedUrl): void
    {
        $spreadsheet = (new XlsxReader())->load($this->fixture([$hyperlink]));
        $sheet = $spreadsheet->getActiveSheet();

        self::assertCount(1, $sheet->getHyperlinkCollection(), "range $ref too large, only first cell linked");
        self::assertSame($expectedUrl, $sheet->getHyperlink('A1')->getUrl());
        self::assertSame(['A1'], $sheet->getCellCollection()->getCoordinates());
        $spreadsheet->disconnectWorksheets();
    }

    public function testSmallRangeIsExpanded(): void
    {
        $spreadsheet = (new XlsxReader())->load($this->fixture(['<hyperlink ref="B2:D4" r:id="rIdLink" tooltip="tip"/>']));
        $sheet = $spreadsheet->getActiveSheet();

        $hyperlinks = $sheet->getHyperlinkCollection();
        self::assertCount(9, $hyperlinks);
        foreach (['B2', 'C2', 'D2', 'B3', 'C3', 'D3', 'B4', 'C4', 'D4'] as $coordinate) {
            self::assertArrayHasKey($coordinate, $hyperlinks);
            self::assertSame(self::EXTERNAL_URL, $hyperlinks[$coordinate]->getUrl());
            self::assertSame('tip', $hyperlinks[$coordinate]->getTooltip());
        }
        $spreadsheet->disconnectWorksheets();
    }

    public function testBudgetIsSharedByHyperlinks(): void
    {
        $file = $this->fixture([
            '<hyperlink ref="A1:A1000" location="Sheet1!Z1"/>',
            '<hyperlink ref="B1:B1000" location="Sheet1!Z1"/>',
            '<hyperlink ref="C1:C1000" location="Sheet1!Z1"/>',
            '<hyperlink ref="D5" location="Sheet1!Z1"/>',
            '<hyperlink ref="E1:E500" location="Sheet1!Z1"/>',
        ]);
        $spreadsheet = (new XlsxReader())->load($file);
        $sheet = $spreadsheet->getActiveSheet();

        self::assertCount(2502, $sheet->getHyperlinkCollection());
        self::assertTrue($sheet->hyperlinkExists('A1000'));
        self::assertTrue($sheet->hyperlinkExists('B1000'));
        self::assertTrue($sheet->hyperlinkExists('C1'), 'first cell of range over budget');
        self::assertFalse($sheet->hyperlinkExists('C2'), 'rest of range over budget');
        self::assertTrue($sheet->hyperlinkExists('D5'), 'single cells are not limited');
        self::assertTrue($sheet->hyperlinkExists('E500'), 'smaller range after the range over budget');
        $spreadsheet->disconnectWorksheets();
    }

    public function testBlocksOfRefOverBudgetUseBudget(): void
    {
        // Counting the 2,500 blocks of the first ref is work too. Its cells
        // do not fit, so the blocks are taken from the budget, and nothing
        // is left for the range of the second ref.
        $file = $this->fixture([
            '<hyperlink ref="' . str_repeat('A1,', 2499) . 'A1:XFD1048576" location="Sheet1!Z1"/>',
            '<hyperlink ref="C1:C2" location="Sheet1!Z1"/>',
        ]);
        $spreadsheet = (new XlsxReader())->load($file);

        self::assertSame(['A1', 'C1'], array_keys($spreadsheet->getActiveSheet()->getHyperlinkCollection()));
        $spreadsheet->disconnectWorksheets();
    }

    /** @return array<string, array{string, int}> */
    public static function budgetBoundary(): array
    {
        return [
            'at budget' => ['A1:A2500', 2500],
            'one over budget' => ['A1:A2501', 1],
        ];
    }

    #[DataProvider('budgetBoundary')]
    public function testBudgetBoundary(string $ref, int $expectedCount): void
    {
        $spreadsheet = (new XlsxReader())->load($this->fixture(['<hyperlink ref="' . $ref . '" location="Sheet1!Z1"/>']));

        self::assertCount($expectedCount, $spreadsheet->getActiveSheet()->getHyperlinkCollection());
        $spreadsheet->disconnectWorksheets();
    }

    public function testCellsOfRangeShareAttributeStrings(): void
    {
        $long = str_repeat('x', 100_000);
        $file = $this->fixture(['<hyperlink ref="A1:A2500" location="' . $long . '" tooltip="' . $long . '" display="' . $long . '"/>']);
        $before = memory_get_usage();
        $spreadsheet = (new XlsxReader())->load($file);
        $used = memory_get_usage() - $before;
        $sheet = $spreadsheet->getActiveSheet();

        self::assertCount(2500, $sheet->getHyperlinkCollection());
        self::assertSame('sheet://' . $long, $sheet->getHyperlink('A2500')->getUrl());
        self::assertSame($long, $sheet->getHyperlink('A2500')->getTooltip());
        self::assertSame($long, $sheet->getHyperlink('A2500')->getDisplay());
        self::assertLessThan(50_000_000, $used, 'long attributes are not copied for each cell');
        $spreadsheet->disconnectWorksheets();
    }

    /** @return array<string, array{string}> */
    public static function separatorRefs(): array
    {
        return [
            'commas only' => [str_repeat(',', 100_000)],
            'spaces only' => [str_repeat(' ', 20_000)],
            'cell followed by spaces' => ['A1' . str_repeat(' ', 20_000)],
            'commas followed by cell' => [str_repeat(',', 100_000) . 'B2'],
        ];
    }

    #[DataProvider('separatorRefs')]
    public function testManySeparatorsLinkOnlyFirstCell(string $ref): void
    {
        $spreadsheet = (new XlsxReader())->load($this->fixture(['<hyperlink ref="' . $ref . '" location="Sheet1!Z1"/>']));
        $firstCell = str_contains($ref, 'B2') ? 'B2' : 'A1';

        self::assertSame([$firstCell], array_keys($spreadsheet->getActiveSheet()->getHyperlinkCollection()));
        $spreadsheet->disconnectWorksheets();
    }

    /** @return array<string, array{string}> */
    public static function refsWithCellOutsideSheet(): array
    {
        return [
            'within budget' => ['XFE1 B2:C3'],
            'over budget' => ['XFE1 A1:Z200'],
        ];
    }

    #[DataProvider('refsWithCellOutsideSheet')]
    public function testCellOutsideSheetInIntersectionStillLoads(string $ref): void
    {
        $spreadsheet = (new XlsxReader())->load($this->fixture([
            '<hyperlink ref="' . $ref . '" location="Sheet1!Z1"/>',
            '<hyperlink ref="D4:E5" location="Sheet1!Z1"/>',
        ]));

        self::assertSame(['D4', 'E4', 'D5', 'E5'], array_keys($spreadsheet->getActiveSheet()->getHyperlinkCollection()));
        $spreadsheet->disconnectWorksheets();
    }

    public function testBudgetIsSharedBySheetsAndResetForEachLoad(): void
    {
        $file = $this->fixture(['<hyperlink ref="A1:A2000" location="Sheet1!Z1"/>'], 2);
        $reader = new XlsxReader();
        for ($load = 1; $load <= 2; ++$load) {
            $spreadsheet = $reader->load($file);
            self::assertCount(2000, $spreadsheet->getSheet(0)->getHyperlinkCollection(), "load $load sheet 1");
            self::assertCount(1, $spreadsheet->getSheet(1)->getHyperlinkCollection(), "load $load sheet 2");
            self::assertTrue($spreadsheet->getSheet(1)->hyperlinkExists('A1'), "load $load sheet 2");
            $spreadsheet->disconnectWorksheets();
        }
    }

    public function testReadDataOnlySkipsHyperlinks(): void
    {
        $reader = new XlsxReader();
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($this->fixture(['<hyperlink ref="A1:XFD1048576" r:id="rIdLink"/>']));

        self::assertSame([], $spreadsheet->getActiveSheet()->getHyperlinkCollection());
        $spreadsheet->disconnectWorksheets();
    }

    public function testLargerBudgetCanBeConfiguredBySubclass(): void
    {
        $reader = new class () extends XlsxReader {
            protected int $maxHyperlinkRangeCells = 5000;
        };
        $spreadsheet = $reader->load($this->fixture(['<hyperlink ref="A1:A3000" location="Sheet1!Z1"/>']));

        self::assertCount(3000, $spreadsheet->getActiveSheet()->getHyperlinkCollection());
        $spreadsheet->disconnectWorksheets();
    }

    /** @param string[] $hyperlinks */
    private function fixture(array $hyperlinks, int $sheetCount = 1): string
    {
        $file = tempnam(sys_get_temp_dir(), 'xlsx-hyperlink-');
        self::assertNotFalse($file);
        $this->files[] = $file;
        $zip = new ZipArchive();
        self::assertTrue($zip->open($file, ZipArchive::OVERWRITE));
        $relsNs = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $packageRelsNs = 'http://schemas.openxmlformats.org/package/2006/relationships';
        $mainNs = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $overrides = $sheets = $sheetRels = '';
        for ($sheetNumber = 1; $sheetNumber <= $sheetCount; ++$sheetNumber) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet' . $sheetNumber . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $sheets .= '<sheet name="Sheet' . $sheetNumber . '" sheetId="' . $sheetNumber . '" r:id="rId' . $sheetNumber . '"/>';
            $sheetRels .= '<Relationship Id="rId' . $sheetNumber . '" Type="' . $relsNs . '/worksheet" Target="worksheets/sheet' . $sheetNumber . '.xml"/>';
            $zip->addFromString(
                'xl/worksheets/sheet' . $sheetNumber . '.xml',
                '<worksheet xmlns="' . $mainNs . '" xmlns:r="' . $relsNs . '"><sheetData/><hyperlinks>' . implode('', $hyperlinks) . '</hyperlinks></worksheet>'
            );
            $zip->addFromString(
                'xl/worksheets/_rels/sheet' . $sheetNumber . '.xml.rels',
                '<Relationships xmlns="' . $packageRelsNs . '"><Relationship Id="rIdLink" Type="' . $relsNs . '/hyperlink" Target="' . self::EXTERNAL_URL . '" TargetMode="External"/></Relationships>'
            );
        }
        $zip->addFromString(
            '[Content_Types].xml',
            '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' . $overrides . '</Types>'
        );
        $zip->addFromString('_rels/.rels', '<Relationships xmlns="' . $packageRelsNs . '"><Relationship Id="rId1" Type="' . $relsNs . '/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<workbook xmlns="' . $mainNs . '" xmlns:r="' . $relsNs . '"><sheets>' . $sheets . '</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="' . $packageRelsNs . '">' . $sheetRels . '</Relationships>');
        self::assertTrue($zip->close());

        return $file;
    }
}
