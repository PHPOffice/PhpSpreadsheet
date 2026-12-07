<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Xlsx;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx\Hyperlinks;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\TestCase;
use ZipArchive;

class HyperlinkHugeRangeTest extends TestCase
{
    private string $filename = '';

    protected function tearDown(): void
    {
        if ($this->filename !== '') {
            unlink($this->filename);
            $this->filename = '';
        }
    }

    private function buildFile(string $ref): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'x');
        $sheet->setCellValue('B2', 'y');
        $sheet->getCell('A1')->getHyperlink()->setUrl('https://example.com/');
        $this->filename = (string) tempnam(sys_get_temp_dir(), 'hl');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save($this->filename);
        $spreadsheet->disconnectWorksheets();

        $zip = new ZipArchive();
        self::assertTrue($zip->open($this->filename));
        $xml = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $newXml = str_replace('<hyperlink ref="A1"', '<hyperlink ref="' . $ref . '"', $xml);
        self::assertNotSame($xml, $newXml);
        $zip->addFromString('xl/worksheets/sheet1.xml', $newXml);
        $zip->close();

        return $this->filename;
    }

    public function testWholeSheetRangeDoesNotExhaustMemory(): void
    {
        $file = $this->buildFile('A1:XFD1048576');
        $spreadsheet = IOFactory::load($file);
        $sheet = $spreadsheet->getActiveSheet();
        self::assertSame('https://example.com/', $sheet->getCell('A1')->getHyperlink()->getUrl());
        self::assertSame('https://example.com/', $sheet->getCell('B2')->getHyperlink()->getUrl());
        self::assertSame('B2', $sheet->getHighestColumn() . $sheet->getHighestRow());
        $spreadsheet->disconnectWorksheets();
    }

    public function testSmallRangeStillExpanded(): void
    {
        $file = $this->buildFile('A1:C3');
        $spreadsheet = IOFactory::load($file);
        $sheet = $spreadsheet->getActiveSheet();
        self::assertSame('https://example.com/', $sheet->getCell('C3')->getHyperlink()->getUrl());
        $spreadsheet->disconnectWorksheets();
    }

    public function testRangeOutsideUsedAreaYieldsNothing(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'x');
        self::assertSame([], Hyperlinks::cellReferences('Z500:XFD1048576', $sheet));
        self::assertSame(['A1'], Hyperlinks::cellReferences('A1:XFD1048576', $sheet));
        $spreadsheet->disconnectWorksheets();
    }
}
