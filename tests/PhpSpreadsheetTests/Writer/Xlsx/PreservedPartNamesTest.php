<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Writer\Xlsx;

use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Shared\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZipArchive;

/**
 * The reader preserves some parts of a file, and the writer puts them back with their names.
 * A name from the file must not leave the package, and must not replace a part which the writer makes.
 */
class PreservedPartNamesTest extends TestCase
{
    private const REL_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const MARKER = 'RAW-PART-FROM-THE-LOADED-FILE';

    private string $infile = '';

    private string $outfile = '';

    protected function tearDown(): void
    {
        foreach ([$this->infile, $this->outfile] as $file) {
            if ($file !== '' && file_exists($file)) {
                unlink($file);
            }
        }
        $this->infile = $this->outfile = '';
    }

    /**
     * Make a small workbook, then add or replace entries in the file.
     *
     * @param array<string, string> $entries
     */
    private function makeFile(array $entries): void
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->setCellValue('A1', 'x');
        $this->infile = File::temporaryFilename();
        (new XlsxWriter($spreadsheet))->save($this->infile);
        $spreadsheet->disconnectWorksheets();

        $zip = new ZipArchive();
        self::assertTrue($zip->open($this->infile));
        foreach ($entries as $name => $content) {
            if ($name === '_rels/.rels') {
                $content = str_replace('</Relationships>', $content . '</Relationships>', (string) $zip->getFromName($name));
            }
            $zip->addFromString($name, $content);
        }
        $zip->close();
    }

    /** @return array<string, string> the entries of the saved file */
    private function loadAndSave(): array
    {
        $spreadsheet = (new XlsxReader())->load($this->infile);
        $this->outfile = File::temporaryFilename();
        (new XlsxWriter($spreadsheet))->save($this->outfile);
        $spreadsheet->disconnectWorksheets();

        return $this->readEntries();
    }

    /** @return array<string, string> */
    private function readEntries(): array
    {
        $entries = [];
        $zip = new ZipArchive();
        self::assertTrue($zip->open($this->outfile));
        for ($i = 0; $i < $zip->numFiles; ++$i) {
            $name = (string) $zip->getNameIndex($i);
            $entries[$name] = (string) $zip->getFromIndex($i);
        }
        $zip->close();

        return $entries;
    }

    private static function sheetRelationships(string $type, string ...$targets): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        foreach (array_values($targets) as $index => $target) {
            $xml .= '<Relationship Id="rId' . ($index + 1) . '" Type="' . self::REL_NS . '/' . $type . '" Target="' . $target . '"/>';
        }

        return $xml . '</Relationships>';
    }

    private static function appProperties(): string
    {
        return '<?xml version="1.0"?>'
            . '<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties">'
            . '<Application>' . self::MARKER . '</Application></Properties>';
    }

    /** @param array<string, string> $entries */
    private static function assertPackageIsClean(array $entries): void
    {
        foreach (array_keys($entries) as $name) {
            self::assertDoesNotMatchRegularExpression('~(^|/)\.{1,2}(/|$)|//|^/|\\\~', $name, 'entry name leaves the package');
        }
        self::assertArrayHasKey('docProps/app.xml', $entries);
        self::assertStringNotContainsString(self::MARKER, $entries['docProps/app.xml'], 'a part of the writer was replaced');
        self::assertArrayHasKey('[Content_Types].xml', $entries);
        self::assertStringNotContainsString(self::MARKER, $entries['[Content_Types].xml'], 'a part of the writer was replaced');
    }

    /** @param array<string, string> $entries */
    #[DataProvider('providerHostileTargets')]
    public function testHostileTargets(array $entries): void
    {
        $this->makeFile($entries);
        self::assertPackageIsClean($this->loadAndSave());
    }

    /** @return array<string, array{array<string, string>}> */
    public static function providerHostileTargets(): array
    {
        $pivotTable = '<?xml version="1.0"?>'
            . '<pivotTableDefinition xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" name="p"/>';
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Default Extension="marker" ContentType="application/' . self::MARKER . '"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '<Override PartName="/xl/sharedStrings.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>'
            . '</Types>';

        return [
            'form control properties' => [[
                'xl/worksheets/_rels/sheet1.xml.rels' => self::sheetRelationships(
                    'ctrlProp',
                    '/..//..//..//tmp/outside.php',
                    '/docProps/app.xml',
                    '../ctrlProps/../../docProps/app.xml'
                ),
                '..//..//..//tmp/outside.php' => self::MARKER,
                'xl/worksheets//..//..//..//tmp/outside.php' => self::MARKER,
                'docProps/app.xml' => self::appProperties(),
            ]],
            'printer settings' => [[
                'xl/worksheets/_rels/sheet1.xml.rels' => self::sheetRelationships(
                    'printerSettings',
                    '/..//..//tmp/outside.bin',
                    '/docProps/app.xml'
                ),
                '..//..//tmp/outside.bin' => self::MARKER,
                'docProps/app.xml' => self::appProperties(),
            ]],
            'pivot table' => [[
                'xl/worksheets/_rels/sheet1.xml.rels' => self::sheetRelationships(
                    'pivotTable',
                    '../../docProps/app.xml',
                    '../../../tmp/outside.xml'
                ),
                '../tmp/outside.xml' => $pivotTable,
                'docProps/app.xml' => self::appProperties(),
            ]],
            'pivot table with absolute targets' => [[
                'xl/worksheets/_rels/sheet1.xml.rels' => self::sheetRelationships(
                    'pivotTable',
                    '/docProps/app.xml',
                    '/../tmp/outside.xml'
                ),
                '../tmp/outside.xml' => $pivotTable,
                'docProps/app.xml' => self::appProperties(),
            ]],
            'pivot cache and records with absolute targets' => [[
                'xl/worksheets/_rels/sheet1.xml.rels' => self::sheetRelationships('pivotTable', '/xl/pivotTables/pivotTable1.xml'),
                'xl/pivotTables/pivotTable1.xml' => $pivotTable,
                'xl/pivotTables/_rels/pivotTable1.xml.rels' => self::sheetRelationships('pivotCacheDefinition', '/docProps/app.xml'),
                'docProps/app.xml' => self::appProperties(),
                'docProps/_rels/app.xml.rels' => self::sheetRelationships('pivotCacheRecords', '/../tmp/outside.xml'),
                '../tmp/outside.xml' => $pivotTable,
            ]],
            'ribbon replaces content types' => [[
                '_rels/.rels' => '<Relationship Id="rId9" Type="http://schemas.microsoft.com/office/2006/relationships/ui/extensibility" Target="[Content_Types].xml"/>',
                '[Content_Types].xml' => $contentTypes,
            ]],
            'ribbon outside the package' => [[
                '_rels/.rels' => '<Relationship Id="rId9" Type="http://schemas.microsoft.com/office/2006/relationships/ui/extensibility" Target="../../tmp/outside.xml"/>',
                '../../tmp/outside.xml' => '<customUI xmlns="http://schemas.microsoft.com/office/2006/01/customui"/>',
            ]],
        ];
    }

    public function testPartsWithPlainNamesAreKept(): void
    {
        $this->makeFile([
            'xl/worksheets/_rels/sheet1.xml.rels' => self::sheetRelationships('ctrlProp', '../ctrlProps/ctrlProp1.xml'),
            'xl/ctrlProps/ctrlProp1.xml' => '<formControlPr xmlns="http://schemas.microsoft.com/office/spreadsheetml/2009/9/main" objectType="CheckBox"/>',
            '_rels/.rels' => '<Relationship Id="rId9" Type="http://schemas.microsoft.com/office/2006/relationships/ui/extensibility" Target="customUI/customUI.xml"/>',
            'customUI/customUI.xml' => '<customUI xmlns="http://schemas.microsoft.com/office/2006/01/customui"/>',
        ]);
        $entries = $this->loadAndSave();
        self::assertPackageIsClean($entries);
        self::assertArrayHasKey('xl/ctrlProps/ctrlProp1.xml', $entries);
        self::assertStringContainsString('CheckBox', $entries['xl/ctrlProps/ctrlProp1.xml']);
        self::assertArrayHasKey('customUI/customUI.xml', $entries);
        self::assertStringContainsString('customUI', $entries['customUI/customUI.xml']);
    }

    public function testAbsoluteTargetsAreKept(): void
    {
        $this->makeFile([
            'xl/worksheets/_rels/sheet1.xml.rels' => self::sheetRelationships('ctrlProp', '/xl/ctrlProps/ctrlProp1.xml'),
            'xl/ctrlProps/ctrlProp1.xml' => '<formControlPr xmlns="http://schemas.microsoft.com/office/spreadsheetml/2009/9/main" objectType="CheckBox"/>',
            '_rels/.rels' => '<Relationship Id="rId9" Type="http://schemas.microsoft.com/office/2006/relationships/ui/extensibility" Target="/customUI/customUI.xml"/>',
            'customUI/customUI.xml' => '<customUI xmlns="http://schemas.microsoft.com/office/2006/01/customui"/>',
        ]);
        $entries = $this->loadAndSave();
        self::assertPackageIsClean($entries);
        self::assertArrayHasKey('xl/ctrlProps/ctrlProp1.xml', $entries);
        self::assertArrayHasKey('customUI/customUI.xml', $entries);
    }

    /**
     * Save a workbook with preserved parts which an application sets, not the reader.
     *
     * @param array<string, string> $ctrlProps
     *
     * @return array<string, string> the entries of the saved file
     */
    private function saveWithParts(string $ribbonTarget, array $ctrlProps): array
    {
        $this->makeFile([]);
        $spreadsheet = (new XlsxReader())->load($this->infile);
        $spreadsheet->setRibbonXMLData($ribbonTarget, self::MARKER);
        $spreadsheet->setRibbonBinObjects(['img1' => 'images/img1.png'], ['images/img1.png' => self::MARKER]);
        $parts = [];
        foreach ($ctrlProps as $path => $content) { //* @phpstan-ignore foreach.unusedKeyFlow (I think phpstan is wrong), foreach.unusedValueFlow (ditto)
            $parts['rId' . (count($parts) + 1)] = ['filePath' => $path, 'relFilePath' => $path, 'content' => $content];
        }
        $codeName = $spreadsheet->getActiveSheet()->getCodeNameString();
        $spreadsheet->setUnparsedLoadedData(['sheets' => [$codeName => ['ctrlProps' => $parts]]]);
        $this->outfile = File::temporaryFilename();
        (new XlsxWriter($spreadsheet))->save($this->outfile);
        $spreadsheet->disconnectWorksheets();

        return $this->readEntries();
    }

    /** @param string[] $expected */
    #[DataProvider('providerLeadingSlash')]
    public function testLeadingSlashIsRemoved(string $ribbonTarget, array $expected): void
    {
        $entries = $this->saveWithParts($ribbonTarget, ['/xl/ctrlProps/ctrlProp1.xml' => self::MARKER]);
        self::assertPackageIsClean($entries);
        foreach (['xl/ctrlProps/ctrlProp1.xml', ...$expected] as $name) {
            self::assertArrayHasKey($name, $entries);
        }
    }

    /** @return array<string, array{string, string[]}> */
    public static function providerLeadingSlash(): array
    {
        return [
            'ribbon in a folder' => ['/customUI/customUI.xml', ['customUI/customUI.xml', 'customUI/_rels/customUI.xml.rels', 'customUI/images/img1.png']],
            //'ribbon in the root' => ['/customUI.xml', ['customUI.xml', '_rels/customUI.xml.rels', 'images/img1.png']],
        ];
    }

    public function testLeadingSlashDoesNotReplaceOrLeave(): void
    {
        $entries = $this->saveWithParts('/[Content_Types].xml', [
            '/docProps/app.xml' => self::MARKER,
            '/xl/workbook.xml' => self::MARKER,
            '/../outside.xml' => self::MARKER,
            '//tmp/outside.xml' => self::MARKER,
            '/' => self::MARKER,
        ]);
        self::assertPackageIsClean($entries);
        self::assertStringNotContainsString(self::MARKER, $entries['xl/workbook.xml']);
        foreach (array_keys($entries) as $name) {
            self::assertStringNotContainsString('outside', $name);
            self::assertNotSame('', $name);
        }
    }
}
