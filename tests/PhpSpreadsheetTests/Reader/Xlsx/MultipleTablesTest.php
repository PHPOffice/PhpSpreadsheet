<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Xlsx;

use DOMDocument;
use DOMElement;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Shared\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Table;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use PHPUnit\Framework\TestCase;
use ZipArchive;

/**
 * The reader finds each table of a sheet through the sheet's relationships part.
 */
class MultipleTablesTest extends TestCase
{
    private const SHEET1_RELS = 'xl/worksheets/_rels/sheet1.xml.rels';

    private string $filename = '';

    protected function setUp(): void
    {
        $this->filename = File::temporaryFilename();
        $spreadsheet = new Spreadsheet();
        $this->addTables($spreadsheet->getActiveSheet(), 'Sales', 12);
        $this->addTables($spreadsheet->createSheet(), 'Costs', 3);
        (new XlsxWriter($spreadsheet))->save($this->filename);
        $spreadsheet->disconnectWorksheets();
    }

    protected function tearDown(): void
    {
        if ($this->filename !== '') {
            @unlink($this->filename);
            $this->filename = '';
        }
    }

    public function testEveryTableOfEverySheetIsRead(): void
    {
        $spreadsheet = (new XlsxReader())->load($this->filename);

        $expected = [];
        for ($i = 1; $i <= 12; ++$i) {
            $expected["Sales{$i}"] = self::expectedRange($i);
        }
        self::assertSame($expected, self::tableNamesAndRanges($spreadsheet->getSheet(0)));
        self::assertSame(
            ['Costs1' => 'A1:C4', 'Costs2' => 'E1:G4', 'Costs3' => 'I1:K4'],
            self::tableNamesAndRanges($spreadsheet->getSheet(1))
        );

        $table = $spreadsheet->getSheet(0)->getTableByName('Sales7');
        self::assertInstanceOf(Table::class, $table);
        self::assertSame('Sales7 Amount', $spreadsheet->getSheet(0)->getCell('AA1')->getValue());
        self::assertSame('Y1:AA4', $table->getRange());
        $spreadsheet->disconnectWorksheets();
    }

    public function testTablesAreReadInTheOrderTheSheetListsThem(): void
    {
        $this->rewriteSheet1Relationships(function (DOMDocument $rels): void {
            $root = $rels->documentElement;
            self::assertNotNull($root);
            $relationships = iterator_to_array($root->childNodes);
            foreach (array_reverse($relationships) as $relationship) {
                $root->appendChild($relationship);
            }
        });

        $spreadsheet = (new XlsxReader())->load($this->filename);

        $names = array_keys(self::tableNamesAndRanges($spreadsheet->getSheet(0)));
        self::assertSame(['Sales1', 'Sales2', 'Sales3'], array_slice($names, 0, 3));
        self::assertSame('Sales12', $names[11]);
        $spreadsheet->disconnectWorksheets();
    }

    public function testTablePartWithoutRelationshipIsSkipped(): void
    {
        $this->rewriteSheet1Relationships(function (DOMDocument $rels): void {
            $removed = 0;
            foreach (iterator_to_array($rels->getElementsByTagName('Relationship')) as $relationship) {
                self::assertInstanceOf(DOMElement::class, $relationship);
                if ($relationship->getAttribute('Id') === 'rId_table_2') {
                    $relationship->parentNode?->removeChild($relationship);
                    ++$removed;
                }
            }
            self::assertSame(1, $removed);
        });

        $spreadsheet = (new XlsxReader())->load($this->filename);

        $tables = self::tableNamesAndRanges($spreadsheet->getSheet(0));
        self::assertCount(11, $tables);
        self::assertArrayNotHasKey('Sales2', $tables);
        self::assertSame('A1:C4', $tables['Sales1']);
        self::assertSame('I1:K4', $tables['Sales3']);
        self::assertCount(3, $spreadsheet->getSheet(1)->getTableCollection());
        $spreadsheet->disconnectWorksheets();
    }

    public function testSheetWithoutRelationshipsPartHasNoTables(): void
    {
        $zip = new ZipArchive();
        self::assertTrue($zip->open($this->filename));
        self::assertTrue($zip->deleteName(self::SHEET1_RELS));
        $zip->close();

        $spreadsheet = (new XlsxReader())->load($this->filename);

        self::assertCount(0, $spreadsheet->getSheet(0)->getTableCollection());
        self::assertSame('Sales1 Region', $spreadsheet->getSheet(0)->getCell('A1')->getValue());
        self::assertCount(3, $spreadsheet->getSheet(1)->getTableCollection());
        $spreadsheet->disconnectWorksheets();
    }

    private function addTables(Worksheet $sheet, string $prefix, int $count): void
    {
        for ($i = 1; $i <= $count; ++$i) {
            $name = "{$prefix}{$i}";
            $column = Coordinate::stringFromColumnIndex(4 * $i - 3);
            $sheet->fromArray([
                ["{$name} Region", "{$name} Year", "{$name} Amount"],
                ['North', 2024, 100 * $i],
                ['South', 2024, 200 * $i],
                ['East', 2025, 300 * $i],
            ], null, "{$column}1");
            $sheet->addTable(new Table(self::expectedRange($i), $name));
        }
    }

    private static function expectedRange(int $i): string
    {
        return Coordinate::stringFromColumnIndex(4 * $i - 3) . '1:'
            . Coordinate::stringFromColumnIndex(4 * $i - 1) . '4';
    }

    /**
     * @return array<string, string>
     */
    private static function tableNamesAndRanges(Worksheet $sheet): array
    {
        $tables = [];
        foreach ($sheet->getTableCollection() as $table) {
            $tables[$table->getName()] = $table->getRange();
        }

        return $tables;
    }

    /**
     * @param callable(DOMDocument): void $change
     */
    private function rewriteSheet1Relationships(callable $change): void
    {
        $zip = new ZipArchive();
        self::assertTrue($zip->open($this->filename));
        $xml = $zip->getFromName(self::SHEET1_RELS);
        self::assertIsString($xml);
        $rels = new DOMDocument();
        self::assertTrue($rels->loadXML($xml));
        $change($rels);
        $newXml = $rels->saveXML();
        self::assertIsString($newXml);
        self::assertTrue($zip->addFromString(self::SHEET1_RELS, $newXml));
        $zip->close();
    }
}
