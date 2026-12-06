<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Writer\Ods;

use DOMDocument;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Ods as OdsWriter;
use PhpOffice\PhpSpreadsheetTests\Functional\AbstractFunctional;

class ControlCharactersTest extends AbstractFunctional
{
    public function testControlCharactersAreLeftOut(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', "a\x01b\x1Fc\x0Bd");
        $sheet->setCellValue('A2', "tab\there\nline");
        $sheet->setCellValue('A3', "link\x02");
        $sheet->getCell('A3')->getHyperlink()->setUrl("https://example.com/a\x05b");
        $sheet->setCellValue('A4', '=CHAR(1)&"x"');
        $sheet->getComment('A1')->setAuthor("auth\x03or")->getText()->createText("com\x04ment");

        $reloaded = $this->writeAndReload($spreadsheet, 'Ods');
        $spreadsheet->disconnectWorksheets();
        $sheet = $reloaded->getActiveSheet();
        self::assertSame('abcd', $sheet->getCell('A1')->getValue());
        self::assertSame("tab\there\nline", $sheet->getCell('A2')->getValue());
        self::assertSame('link', $sheet->getCell('A3')->getValue());
        self::assertSame('https://example.com/ab', $sheet->getCell('A3')->getHyperlink()->getUrl());
        self::assertSame('x', $sheet->getCell('A4')->getOldCalculatedValue());
        self::assertSame('comment', $sheet->getComment('A1')->getText()->getPlainText());
        $reloaded->disconnectWorksheets();
    }

    public function testContentIsValidXml(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', "a\x01b");
        $sheet->getComment('A1')->setAuthor("auth\x03or")->getText()->createText("com\x04ment");
        $sheet->setCellValue('A2', 'link');
        $sheet->getCell('A2')->getHyperlink()->setUrl("https://example.com/a\x05b");
        $data = (new OdsWriter\Content(new OdsWriter($spreadsheet)))->write();
        $spreadsheet->disconnectWorksheets();

        $dom = new DOMDocument();
        self::assertTrue(@$dom->loadXML($data));
        self::assertStringContainsString('<text:p>ab</text:p>', $data);
        self::assertStringContainsString('<dc:creator>author</dc:creator>', $data);
        self::assertStringContainsString('xlink:href="https://example.com/ab"', $data);
    }
}
