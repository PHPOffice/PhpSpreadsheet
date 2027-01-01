<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Security;

use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Reader\Security\XmlScanner;
use PhpOffice\PhpSpreadsheet\Reader\Xls;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Reader\Xml;
use PhpOffice\PhpSpreadsheet\Shared\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use XMLReader;
use ZipArchive;

class XmlScannerTest extends TestCase
{
    #[DataProvider('providerValidXML')]
    public function testValidXML(string $filename, string $expectedResult): void
    {
        $reader = XmlScanner::getInstance(new Xml());
        $result = $reader->scanFile($filename);
        self::assertEquals($expectedResult, $result);
    }

    public static function providerValidXML(): array
    {
        $tests = [];
        $glob = glob('tests/data/Reader/Xml/XEETestValid*.xml');
        self::assertNotFalse($glob);
        foreach ($glob as $file) {
            $filename = realpath($file);
            $expectedResult = (string) file_get_contents($file);
            if (preg_match('/UTF-16(LE|BE)?/', $file, $matches) == 1) {
                $expectedResult = (string) mb_convert_encoding($expectedResult, 'UTF-8', $matches[0]);
                $expectedResult = preg_replace('/encoding\s*=\s*[\'"]UTF-\d+(LE|BE)?[\'"]/', '', $expectedResult) ?? $expectedResult;
            }
            $tests[basename($file)] = [(string) $filename, $expectedResult];
        }

        return $tests;
    }

    #[DataProvider('providerInvalidXML')]
    public function testInvalidXML(string $filename): void
    {
        $this->expectException(ReaderException::class);
        $this->expectExceptionMessageMatches('/Detected use of ENTITY|UTF-7 encoding not permitted/');

        $reader = new Xml();
        $reader->load($filename);
    }

    #[DataProvider('providerInvalidXML')]
    public function testInvalidXMLString(string $filename): void
    {
        $this->expectException(ReaderException::class);
        $this->expectExceptionMessageMatches('/Detected use of ENTITY|UTF-7 encoding not permitted/');

        $reader = new Xml();
        $contents = file_get_contents($filename);
        self::assertNotFalse($contents);
        $reader->loadSpreadsheetFromString($contents);
    }

    public static function providerInvalidXML(): array
    {
        $tests = [];
        $glob = glob('tests/data/Reader/Xml/XEETestInvalidUTF*.xml');
        self::assertNotFalse($glob);
        foreach ($glob as $file) {
            $filename = realpath($file);
            $tests[basename($file)] = [(string) $filename];
        }

        return $tests;
    }

    public function testGetSecurityScannerForXmlBasedReader(): void
    {
        $fileReader = new Xlsx();
        $scanner = $fileReader->getSecurityScanner();

        //    Must return an object...
        //    ... of the correct type
        self::assertInstanceOf(XmlScanner::class, $scanner);
    }

    public function testGetSecurityScannerForNonXmlBasedReader(): void
    {
        $fileReader = new Xls();
        $scanner = $fileReader->getSecurityScanner();
        //    Must return a null...
        self::assertNull($scanner);
    }

    public function testGetSecurityScannerForNonXmlBasedReader2(): void
    {
        $this->expectException(ReaderException::class);
        $this->expectExceptionMessage('Security scanner is unexpectedly null');
        $fileReader = new Xls();
        $fileReader->getSecurityScannerOrThrow();
    }

    #[DataProvider('providerValidXMLForCallback')]
    public function testSecurityScanWithCallback(string $filename, string $expectedResult): void
    {
        $fileReader = new Xlsx();
        $scanner = $fileReader->getSecurityScannerOrThrow();
        $scanner->setAdditionalCallback('strrev');
        $xml = $scanner->scanFile($filename);

        self::assertEquals(strrev($expectedResult), $xml);
    }

    public static function providerValidXMLForCallback(): array
    {
        $tests = [];
        $glob = glob('tests/data/Reader/Xml/SecurityScannerWithCallback*.xml');
        self::assertNotFalse($glob);
        foreach ($glob as $file) {
            $tests[basename($file)] = [(string) realpath($file), (string) file_get_contents($file)];
        }

        return $tests;
    }

    public function testLibxmlDisableEntityLoaderIsRestoredWithoutShutdown(): void
    {
        $reader = new Xlsx();
        unset($reader);

        $reader = new XMLReader();
        $opened = $reader->open('tests/data/Reader/Xml/SecurityScannerWithCallbackExample.xml');
        self::assertTrue($opened);
    }

    public function testEncodingAllowsMixedCase(): void
    {
        $scanner = new XmlScanner();
        $output = $scanner->scan($input = '<?xml version="1.0" encoding="utf-8"?><foo>bar</foo>');
        self::assertSame($input, $output);
    }

    #[DataProvider('providerInvalidXlsx')]
    public function testInvalidXlsx(string $filename, string $message): void
    {
        $this->expectException(ReaderException::class);
        $this->expectExceptionMessage($message);
        $reader = new Xlsx();
        $reader->load("tests/data/Reader/XLSX/$filename");
    }

    public static function providerInvalidXlsx(): array
    {
        return [
            ['utf7white.dontuse', 'UTF-7 encoding not permitted'],
            ['utf7quoteorder.dontuse', 'UTF-7 encoding not permitted'],
            ['utf8and16.dontuse', 'Double encoding not permitted'],
            ['utf8and16.entity.dontuse', 'Detected use of ENTITY'],
            ['utf8entity.dontuse', 'Detected use of ENTITY'],
            ['utf16entity.dontuse', 'Detected use of ENTITY'],
            ['ebcdic.dontuse', 'EBCDIC encoding not permitted'],
            ['v2.xlsx', 'EBCDIC encoding not permitted'],
        ];
    }

    /**
     * Removing an encoding declaration must not join the text around it into a new declaration.
     */
    #[DataProvider('providerNestedEncoding')]
    public function testNestedEncodingDeclaration(string $declaration): void
    {
        $this->expectException(ReaderException::class);
        $this->expectExceptionMessage('UTF-7 encoding not permitted');
        $scanner = new XmlScanner();
        $scanner->scan('<?xml version="1.0" ' . $declaration . '?>' . "\n"
            . '+ADw-!DOCTYPE foo [+ADw-!ENTITY e "from doctype">]><foo>&e;</foo>');
    }

    public static function providerNestedEncoding(): array
    {
        return [
            'one level' => ['encencoding="ASCII"oding="UTF-7"'],
            'two levels' => ['encencencoding="ASCII"oding="ASCII"oding="UTF-7"'],
            'single quotes' => ["encencoding='ISO-8859-1'oding='utf-7'"],
            'spaces' => ['encencoding = "ASCII"oding = "UTF-7"'],
        ];
    }

    public function testNestedEncodingDeclarationIsRemoved(): void
    {
        $scanner = new XmlScanner();
        $output = $scanner->scan('<?xml version="1.0" encencoding="ASCII"oding="ISO-8859-1"?><foo>bar</foo>');
        self::assertStringNotContainsString('encoding', $output);
        self::assertStringContainsString('<foo>bar</foo>', $output);
    }

    public function testNestedEncodingDeclarationInXlsx(): void
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->setCellValue('A1', 'x');
        $file = File::temporaryFilename();
        (new XlsxWriter($spreadsheet))->save($file);
        $spreadsheet->disconnectWorksheets();

        $zip = new ZipArchive();
        self::assertTrue($zip->open($file));
        $sheet = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $sheet = (string) preg_replace('/^<\?xml[^>]*\?>\s*/', '', $sheet);
        $zip->addFromString(
            'xl/worksheets/sheet1.xml',
            '<?xml version="1.0" encencoding="ASCII"oding="UTF-7"?>' . "\n"
            . '+ADw-!DOCTYPE worksheet [+ADw-!ENTITY e "from doctype">]>' . "\n" . $sheet
        );
        $zip->close();

        $reader = new Xlsx();
        foreach (['listWorksheetInfo', 'load'] as $method) {
            try {
                $reader->$method($file);
                self::fail("$method() did not throw");
            } catch (ReaderException $e) {
                self::assertSame('UTF-7 encoding not permitted', $e->getMessage(), $method);
            }
        }
        unlink($file);
    }

    /**
     * The text behind a UTF-8 BOM must not start with a different BOM: libxml uses the second one.
     */
    #[DataProvider('providerBomBehindUtf8Bom')]
    public function testBomBehindUtf8Bom(string $bom, string $charset): void
    {
        $this->expectException(ReaderException::class);
        $this->expectExceptionMessage('Double encoding not permitted');
        $scanner = new XmlScanner();
        $scanner->scan(
            "\u{FEFF}" . $bom
            . mb_convert_encoding('<?xml version="1.0" encoding="UTF-7"       ?>', $charset, 'UTF-8')
            . '+ADwAIQ-DOCTYPE foo [+ADwAIQ-ENTITY e "from doctype">]><foo>&e;</foo>'
        );
    }

    public static function providerBomBehindUtf8Bom(): array
    {
        return [
            'UTF-16LE' => ["\xFF\xFE", 'UTF-16LE'],
            'UTF-16BE' => ["\xFE\xFF", 'UTF-16BE'],
            'UTF-32LE' => ["\xFF\xFE\x00\x00", 'UTF-32LE'],
            'UTF-32BE' => ["\x00\x00\xFE\xFF", 'UTF-32BE'],
        ];
    }

    #[DataProvider('providerValidEncodings')]
    public function testValidEncodings(string $bom, string $charset): void
    {
        $xml = '<?xml version="1.0" encoding="' . $charset . '"?><foo>café</foo>';
        $output = (new XmlScanner())->scan($bom . mb_convert_encoding($xml, $charset, 'UTF-8'));
        $parsed = simplexml_load_string($output);
        self::assertNotFalse($parsed);
        self::assertSame('café', (string) $parsed);
    }

    public static function providerValidEncodings(): array
    {
        return [
            'UTF-8' => ['', 'UTF-8'],
            'UTF-8 with BOM' => ["\u{FEFF}", 'UTF-8'],
            'UTF-16LE with BOM' => ["\xFF\xFE", 'UTF-16LE'],
            'UTF-16BE with BOM' => ["\xFE\xFF", 'UTF-16BE'],
            'ISO-8859-1' => ['', 'ISO-8859-1'],
            'windows-1252' => ['', 'windows-1252'],
        ];
    }

    #[DataProvider('providerValidUtf16')]
    public function testValidUtf16(string $filename): void
    {
        $reader = new Xlsx();
        $spreadsheet = $reader->load("tests/data/Reader/XLSX/$filename");
        $sheet = $spreadsheet->getActiveSheet();
        self::assertSame(1, $sheet->getCell('A1')->getValue());
        $spreadsheet->disconnectWorksheets();
    }

    public static function providerValidUtf16(): array
    {
        return [
            ['utf16be.xlsx'],
            ['utf16be.bom.xlsx'],
        ];
    }
}
