<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Xlsx;

use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZipArchive;

class SheetParsedOnceTest extends TestCase
{
    private const SHEET = 'xl/worksheets/sheet1.xml';

    private string $filename = '';

    protected function tearDown(): void
    {
        if ($this->filename !== '') {
            unlink($this->filename);
            $this->filename = '';
        }
    }

    /** @param callable(string): string $changeSheetXml */
    private function createFile(callable $changeSheetXml): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([[1, 'two'], ['=A1+1', 4]]);
        $sheet->mergeCells('C1:D1');
        $sheet->getPageSetup()->setFitToWidth(3);
        $sheet->getCell('B2')->getDataValidation()
            ->setType(DataValidation::TYPE_WHOLE)
            ->setFormula1('1')
            ->setFormula2('9');
        $this->filename = File::temporaryFilename();
        (new XlsxWriter($spreadsheet))->save($this->filename);
        $spreadsheet->disconnectWorksheets();

        $zip = new ZipArchive();
        self::assertTrue($zip->open($this->filename));
        $xml = $zip->getFromName(self::SHEET);
        self::assertIsString($xml);
        $zip->addFromString(self::SHEET, $changeSheetXml($xml));
        $zip->close();
    }

    public function testEachSheetIsParsedOnce(): void
    {
        $this->createFile(fn (string $xml): string => $xml);
        $reader = new Xlsx();
        $count = 0;
        $reader->getSecurityScannerOrThrow()->setAdditionalCallback(
            function (string $xml) use (&$count): string {
                $count += (int) str_contains($xml, '<sheetData');

                return $xml;
            }
        );
        $spreadsheet = $reader->load($this->filename);
        self::assertSame(1, $count);

        $sheet = $spreadsheet->getActiveSheet();
        self::assertSame([[1, 'two'], ['=A1+1', 4]], $sheet->rangeToArray('A1:B2', null, false, false));
        self::assertSame(['C1:D1' => 'C1:D1'], $sheet->getMergeCells());
        self::assertSame(3, $sheet->getPageSetup()->getFitToWidth());
        self::assertSame('9', $sheet->getCell('B2')->getDataValidation()->getFormula2());
        $spreadsheet->disconnectWorksheets();
    }

    public function testPrefixedNamespace(): void
    {
        $this->createFile(function (string $xml): string {
            $xml = (string) preg_replace('~<(/?)(?=[A-Za-z]+[\s/>])~', '<$1x:', $xml);

            return str_replace(' xmlns="', ' xmlns:x="', $xml);
        });
        $spreadsheet = (new Xlsx())->load($this->filename);
        $sheet = $spreadsheet->getActiveSheet();
        self::assertSame([[1, 'two'], ['=A1+1', 4]], $sheet->rangeToArray('A1:B2', null, false, false));
        self::assertSame(['C1:D1' => 'C1:D1'], $sheet->getMergeCells());
        $spreadsheet->disconnectWorksheets();
    }

    #[DataProvider('providerMalformed')]
    public function testMalformedSheetStillWarns(bool $readDataOnly): void
    {
        $this->createFile(fn (string $xml): string => str_replace('</sheetData>', '', $xml));
        $warnings = [];
        set_error_handler(function (int $errno, string $message) use (&$warnings): bool {
            if (error_reporting() & $errno) {
                $warnings[] = $message;
            }

            return true;
        });

        try {
            $spreadsheet = (new Xlsx())->setReadDataOnly($readDataOnly)->load($this->filename);
        } finally {
            restore_error_handler();
        }
        self::assertStringContainsString('simplexml_load_string()', $warnings[0] ?? '');
        self::assertNull($spreadsheet->getActiveSheet()->getCell('A1')->getValue());
        $spreadsheet->disconnectWorksheets();
    }

    /** @return array<string, array{bool}> */
    public static function providerMalformed(): array
    {
        return ['all data' => [false], 'read data only' => [true]];
    }
}
