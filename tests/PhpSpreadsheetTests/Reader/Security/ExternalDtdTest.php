<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Security;

use PhpOffice\PhpSpreadsheet\Reader\BaseReader;
use PhpOffice\PhpSpreadsheet\Reader\Gnumeric;
use PhpOffice\PhpSpreadsheet\Reader\Ods;
use PhpOffice\PhpSpreadsheet\Reader\Security\XmlScanner;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Ods as OdsWriter;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use Throwable;
use ZipArchive;

/**
 * The XMLReader paths must not load an external DTD or an external
 * entity, even if a document gets past the security scanner.
 */
class ExternalDtdTest extends TestCase
{
    private const SCHEME = 'pssdtdtest';

    private string $file = '';

    protected function setUp(): void
    {
        ExternalDtdTestWrapper::$opened = [];
        stream_wrapper_register(self::SCHEME, ExternalDtdTestWrapper::class);
    }

    protected function tearDown(): void
    {
        stream_wrapper_unregister(self::SCHEME);
        if ($this->file !== '' && file_exists($this->file)) {
            unlink($this->file);
        }
        $this->file = '';
    }

    /**
     * A reader whose scanner finds nothing, as if a document got past it.
     *
     * @param class-string<BaseReader> $readerClass
     */
    private static function readerWithoutScanner(string $readerClass): BaseReader
    {
        $reader = new $readerClass();
        $property = new ReflectionProperty(BaseReader::class, 'securityScanner');
        $property->setValue($reader, new XmlScanner('<!NO-SUCH-PATTERN'));

        return $reader;
    }

    /**
     * Replace the XML declaration of a document with a document type
     * which refers to an external DTD, an external parameter entity
     * and an external general entity, and use the general entity
     * just after the root start tag.
     */
    private static function withDoctype(string $root, string $xml): string
    {
        $xml = (string) preg_replace('/^<\?xml[^>]*\?>\s*/', '', $xml);
        $xml = (string) preg_replace('/<' . preg_quote($root, '/') . '\b[^>]*>/', '$0&ext;', $xml, 1);

        return '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<!DOCTYPE ' . $root . ' SYSTEM "' . self::SCHEME . '://dtd" ['
            . '<!ENTITY % pe SYSTEM "' . self::SCHEME . '://parameter-entity"> %pe; '
            . '<!ENTITY ext SYSTEM "' . self::SCHEME . '://general-entity">'
            . ']>' . "\n"
            . $xml;
    }

    private function zipFileWithDoctype(string $writerClass, string $entry, string $root): void
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->setCellValue('A1', 'x');
        $this->file = File::temporaryFilename();
        /** @var OdsWriter|XlsxWriter $writer */
        $writer = new $writerClass($spreadsheet);
        $writer->save($this->file);
        $spreadsheet->disconnectWorksheets();

        $zip = new ZipArchive();
        self::assertTrue($zip->open($this->file));
        $zip->addFromString($entry, self::withDoctype($root, (string) $zip->getFromName($entry)));
        $zip->close();
    }

    /**
     * Call the reader. Only the opened URLs matter here: a document type node
     * can stop a reader, which never sees one after the scanner.
     */
    private function callReader(BaseReader $reader, string $method): void
    {
        try {
            $reader->$method($this->file);
        } catch (Throwable) {
        }
    }

    /** @return array<string, array{string}> */
    public static function providerMethods(): array
    {
        return [
            'listWorksheetInfo' => ['listWorksheetInfo'],
            'listWorksheetNames' => ['listWorksheetNames'],
        ];
    }

    public function testXlsx(): void
    {
        $this->zipFileWithDoctype(XlsxWriter::class, 'xl/worksheets/sheet1.xml', 'worksheet');
        $this->callReader(self::readerWithoutScanner(Xlsx::class), 'listWorksheetInfo');
        self::assertSame([], ExternalDtdTestWrapper::$opened);
    }

    #[DataProvider('providerMethods')]
    public function testOds(string $method): void
    {
        $this->zipFileWithDoctype(OdsWriter::class, 'content.xml', 'office:document-content');
        $this->callReader(self::readerWithoutScanner(Ods::class), $method);
        self::assertSame([], ExternalDtdTestWrapper::$opened);
    }

    #[DataProvider('providerMethods')]
    public function testGnumeric(string $method): void
    {
        $xml = (string) gzdecode((string) file_get_contents('tests/data/Reader/Gnumeric/apostrophe3a.gnumeric'));
        $this->file = File::temporaryFilename();
        file_put_contents($this->file, self::withDoctype('gnm:Workbook', $xml));
        $this->callReader(self::readerWithoutScanner(Gnumeric::class), $method);
        self::assertSame([], ExternalDtdTestWrapper::$opened);
    }
}
