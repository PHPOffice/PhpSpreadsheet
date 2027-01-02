<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Writer\Html;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Exception as WriterException;
use PhpOffice\PhpSpreadsheet\Writer\Html as HtmlWriter;
use PHPUnit\Framework\TestCase;

class CellLimitTest extends TestCase
{
    private Spreadsheet $spreadsheet;

    protected function setUp(): void
    {
        $this->spreadsheet = new Spreadsheet();
    }

    protected function tearDown(): void
    {
        $this->spreadsheet->disconnectWorksheets();
        unset($this->spreadsheet);
    }

    public function testDefault(): void
    {
        $this->expectException(WriterException::class);
        $this->expectExceptionMessage('Exceeding cell limit');
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getCell('XFD1048576')->setValue(1);
        $writer = new HtmlWriter($spreadsheet);

        try {
            $writer->save('php://output');
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    public function testFailEvenWithSetting(): void
    {
        $this->expectException(WriterException::class);
        $this->expectExceptionMessage('Exceeding cell limit');
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getCell('D10')->setValue(1);
        $writer = new HtmlWriter($spreadsheet);
        $writer->setMaxCells(36);

        try {
            $writer->generateHtmlAll();
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    public function testFailEvenWithSettingSheetData(): void
    {
        $this->expectException(WriterException::class);
        $this->expectExceptionMessage('Exceeding cell limit');
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getCell('D10')->setValue(1);
        $writer = new HtmlWriter($spreadsheet);
        $writer->setMaxCells(36);

        try {
            $writer->generateSheetData();
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    public function testSuccessSheetData(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getCell('D10')->setValue(1);
        $writer = new HtmlWriter($spreadsheet);
        $writer->setMaxCells(46);

        try {
            $data = $writer->generateSheetData();
            self::assertStringContainsString('<td class="column3 style0 n">1</td>', $data);
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    public function testSucceedWithSetting(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getCell('D10')->setValue(1);
        $writer = new HtmlWriter($spreadsheet);
        $writer->setMaxCells(40)
            ->setLineEnding("\n");
        $html = $writer->generateHtmlAll();
        self::assertSame(40, substr_count($html, '<td'));
    }

    public function testMergeFail1(): void
    {
        $this->expectException(WriterException::class);
        $this->expectExceptionMessage('Exceeding merged cell limit');
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getCell('A1')->setValue(1);
        $sheet->mergeCells('A1:XFD1048576');
        $writer = new HtmlWriter($spreadsheet);

        try {
            $writer->generateHtmlAll();
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    public function testMergeFail2(): void
    {
        $this->expectException(WriterException::class);
        $this->expectExceptionMessage('Exceeding merged cell limit');
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getCell('A1')->setValue(1);
        $sheet->mergeCells('A1:IV65536');
        $writer = new HtmlWriter($spreadsheet);

        try {
            $writer->generateHtmlAll();
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    public function testMergeFail3(): void
    {
        $this->expectException(WriterException::class);
        $this->expectExceptionMessage('Exceeding cell limit');
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getCell('A1')->setValue(1);
        $sheet->mergeCells('XFC1048575:XFD1048576');
        $writer = new HtmlWriter($spreadsheet);

        try {
            $writer->generateHtmlAll();
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    public function testMergeFail4(): void
    {
        $this->expectException(WriterException::class);
        $this->expectExceptionMessage('Exceeding merged cell limit');
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getCell('A1')->setValue(1);
        $sheet->mergeCells('A1:E100');
        $writer = new HtmlWriter($spreadsheet);
        $writer->setMaxMergeCells(400);

        try {
            $writer->generateHtmlAll();
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    public function testMergeSucceed1(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getCell('A1')->setValue(1);
        $sheet->mergeCells('A1:E100');
        $writer = new HtmlWriter($spreadsheet);
        $writer->setMaxMergeCells(500);

        try {
            $html = $writer->generateHtmlAll();
            self::assertStringContainsString('<td class="column0 style0 n style0" colspan="5" rowspan="100">1</td>', $html);
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }
}
