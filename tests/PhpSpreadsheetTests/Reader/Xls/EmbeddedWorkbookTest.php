<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Xls;

use PhpOffice\PhpSpreadsheet\Reader\Xls as XlsReader;
use PhpOffice\PhpSpreadsheet\Shared\File;
use PhpOffice\PhpSpreadsheet\Shared\OLE;
use PhpOffice\PhpSpreadsheet\Shared\OLE\PPS;
use PhpOffice\PhpSpreadsheet\Shared\OLE\PPS\Root;
use PhpOffice\PhpSpreadsheet\Shared\OLERead;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls as XlsWriter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class EmbeddedWorkbookTest extends TestCase
{
    private const SUMMARY = "\x05SummaryInformation";
    private const DOCUMENT_SUMMARY = "\x05DocumentSummaryInformation";

    private string $filename = '';

    protected function setUp(): void
    {
        $this->filename = File::temporaryFilename();
    }

    protected function tearDown(): void
    {
        unlink($this->filename);
    }

    /** @param PPS[] $children */
    private static function entry(string $name, int $type, string $data = '', array $children = []): PPS
    {
        return new PPS(null, OLE::ascToUcs($name), $type, null, null, null, null, null, $data, $children);
    }

    /**
     * The streams of a workbook with the given text as title of the sheet, of the workbook, and as category.
     *
     * @return PPS[]
     */
    private function workbookStreams(string $text): array
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->setTitle($text)->setCellValue('A1', $text);
        $spreadsheet->getProperties()->setTitle($text)->setCategory($text);
        (new XlsWriter($spreadsheet))->save($this->filename);
        $spreadsheet->disconnectWorksheets();
        $ole = new OLERead();
        $ole->read($this->filename);

        return [
            self::entry('Workbook', OLE::OLE_PPS_TYPE_FILE, (string) $ole->getStream($ole->wrkbook)),
            self::entry(self::SUMMARY, OLE::OLE_PPS_TYPE_FILE, (string) $ole->getStream($ole->summaryInformation)),
            self::entry(self::DOCUMENT_SUMMARY, OLE::OLE_PPS_TYPE_FILE, (string) $ole->getStream($ole->documentSummaryInformation)),
        ];
    }

    /** @param PPS[] $entries */
    private function saveContainer(array $entries): void
    {
        $handle = fopen($this->filename, 'wb');
        self::assertNotFalse($handle);
        $root = new Root(null, null, []);
        $root->children = $entries;
        $root->save($handle);
        fclose($handle);
    }

    /** @return array<string, array{string[]}> */
    public static function storageProvider(): array
    {
        return [
            'one embedded workbook' => [['MBD0001A2B3']],
            'embedded workbooks before and after the main one' => [['A', 'B', 'C']],
            'no embedded workbook' => [[]],
        ];
    }

    /** @param string[] $storages */
    #[DataProvider('storageProvider')]
    public function testMainWorkbookIsRead(array $storages): void
    {
        $entries = $this->workbookStreams('Main');
        foreach ($storages as $storage) {
            $entries[] = self::entry($storage, OLE::OLE_PPS_TYPE_DIR, '', $this->workbookStreams('Embedded'));
        }
        $this->saveContainer($entries);

        $reader = new XlsReader();
        self::assertTrue($reader->canRead($this->filename));
        self::assertSame(['Main'], $reader->listWorksheetNames($this->filename));
        $spreadsheet = $reader->load($this->filename);
        self::assertSame(['Main'], $spreadsheet->getSheetNames());
        self::assertSame('Main', $spreadsheet->getActiveSheet()->getCell('A1')->getValue());
        self::assertSame('Main', $spreadsheet->getProperties()->getTitle());
        self::assertSame('Main', $spreadsheet->getProperties()->getCategory());
        $spreadsheet->disconnectWorksheets();
    }

    public function testWorkbookIsFoundWithoutDirectoryTree(): void
    {
        $this->saveContainer($this->workbookStreams('Main'));
        // Remove the root entry's pointer to its children.
        $data = (string) file_get_contents($this->filename);
        $root = strpos($data, OLE::ascToUcs('Root Entry'));
        self::assertNotFalse($root);
        file_put_contents($this->filename, substr_replace($data, "\xff\xff\xff\xff", $root + OLERead::CHILD_POS, 4));

        $spreadsheet = (new XlsReader())->load($this->filename);
        self::assertSame('Main', $spreadsheet->getActiveSheet()->getCell('A1')->getValue());
        self::assertSame('Main', $spreadsheet->getProperties()->getTitle());
        $spreadsheet->disconnectWorksheets();
    }
}
