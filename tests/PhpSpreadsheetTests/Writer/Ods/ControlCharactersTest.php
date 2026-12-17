<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Writer\Ods;

use DOMDocument;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Exception as WriterException;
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

    public function testMetaIsValidXml(): void
    {
        $spreadsheet = new Spreadsheet();
        $properties = $spreadsheet->getProperties();
        $properties->setCreator("cre\x01ator");
        $properties->setTitle("ti\x02tle");
        $properties->setDescription("des\x03cription");
        $properties->setSubject("sub\x04ject");
        $properties->setKeywords("key\x05words");
        $properties->setLanguage("en\x06-US");
        $properties->setCompany("com\x07pany");
        $properties->setCategory("cat\x0Begory");
        $properties->setCustomProperty("cus\x0Ctom", "val\x0Eue");
        $data = (new OdsWriter\Meta(new OdsWriter($spreadsheet)))->write();
        $spreadsheet->disconnectWorksheets();

        $dom = new DOMDocument();
        self::assertTrue(@$dom->loadXML($data));
        self::assertStringContainsString('<meta:initial-creator>creator</meta:initial-creator>', $data);
        self::assertStringContainsString('<dc:creator>creator</dc:creator>', $data);
        self::assertStringContainsString('<dc:title>title</dc:title>', $data);
        self::assertStringContainsString('<dc:description>description</dc:description>', $data);
        self::assertStringContainsString('<dc:subject>subject</dc:subject>', $data);
        self::assertStringContainsString('<meta:keyword>keywords</meta:keyword>', $data);
        self::assertStringContainsString('<dc:language>en-US</dc:language>', $data);
        self::assertStringContainsString('<meta:user-defined meta:name="Company">company</meta:user-defined>', $data);
        self::assertStringContainsString('<meta:user-defined meta:name="category">category</meta:user-defined>', $data);
        self::assertStringContainsString('<meta:user-defined meta:name="custom">value</meta:user-defined>', $data);
    }

    public function testMetaRoundTrip(): void
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()->setCreator("cre\x01ator")->setTitle("ti\x02tle");
        $spreadsheet->getActiveSheet()->setCellValue('A1', 'x');

        $reloaded = $this->writeAndReload($spreadsheet, 'Ods');
        $spreadsheet->disconnectWorksheets();
        self::assertSame('creator', $reloaded->getProperties()->getCreator());
        self::assertSame('title', $reloaded->getProperties()->getTitle());
        $reloaded->disconnectWorksheets();
    }

    public function testControlCharacterInWorksheetTitleIsRejected(): void
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->setTitle("she\x01et");
        $writer = new OdsWriter($spreadsheet);

        try {
            $this->expectException(WriterException::class);
            $this->expectExceptionMessage('Worksheet 1 title contains control characters');
            $writer->save('php://memory');
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }
}
