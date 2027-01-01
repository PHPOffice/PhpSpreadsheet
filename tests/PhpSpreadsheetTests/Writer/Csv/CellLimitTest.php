<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Writer\Csv;

use PhpOffice\PhpSpreadsheet\Reader\Csv as CsvReader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv as CsvWriter;
use PhpOffice\PhpSpreadsheet\Writer\Exception as WriterException;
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
        $writer = new CsvWriter($spreadsheet);

        try {
            $writer->save('php:://output');
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    public function testDefault2(): void
    {
        $this->expectException(WriterException::class);
        $this->expectExceptionMessage('Exceeding2 cell limit');
        $spreadsheet = new Spreadsheet();
        $spreadsheet->returnArrayAsArray();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getCell('A1048576')->setValue('=SEQUENCE(1,16384)');
        $writer = new CsvWriter($spreadsheet);

        try {
            $writer->save('php:://output');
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
        $writer = new CsvWriter($spreadsheet);
        $writer->setMaxCells(36);

        try {
            $writer->save('php:://output');
        } finally {
            $spreadsheet->disconnectWorksheets();
        }
    }

    public function testSucceedWithSetting(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getCell('D10')->setValue(1);
        $writer = new CsvWriter($spreadsheet);
        $writer->setMaxCells(40)
            ->setLineEnding("\n")
            ->setEnclosureRequired(false);
        ob_start();
        $writer->save('php://output');
        $byteSize = ob_get_length();
        ob_end_clean();
        // each of the first 9 rows contains 3 commas plus newline - 36 bytes in all
        // last line contains 3 commas plus 1 plus newline - 5 bytes
        self::assertSame(41, $byteSize);
        $spreadsheet->disconnectWorksheets();
    }

    public function testEmbeddedCmd(): void
    {
        $data = <<<EOF
            =ROW(),@SUM(1+1)*cmd|' /C calc'!A0,=COLUMN()
            =ROW(),=SUM(1+1)*cmd|' /C calc'!A0,=COLUMN()
            =ROW(),+SUM(1+1)*cmd|' /C calc'!A0,=COLUMN()
            =ROW(),-SUM(1+1)*cmd|' /C calc'!A0,=COLUMN()
            EOF;
        $reader = new CsvReader();
        $spreadsheet = $reader->loadSpreadsheetFromString($data);
        $sheet = $spreadsheet->getActiveSheet();
        $writer = new CsvWriter($spreadsheet);
        $writer->setMaxCells(40)
            ->setLineEnding("\n")
            ->setEnclosureRequired(false);
        ob_start();
        $writer->save('php://output');
        $data = ob_get_contents();
        ob_end_clean();
        $expected = <<<EOF
            1, @SUM(1+1)*cmd|' /C calc'!A0,3
            2, =SUM(1+1)*cmd|' /C calc'!A0,3
            3, +SUM(1+1)*cmd|' /C calc'!A0,3
            4, -SUM(1+1)*cmd|' /C calc'!A0,3
            
            EOF;
        self::assertSame($expected, $data);
        $spreadsheet->disconnectWorksheets();
    }

    public function testEmbeddedCmdNoPrecalc(): void
    {
        $data = <<<EOF
            =ROW(),@SUM(1+1)*cmd|' /C calc'!A0,=COLUMN()
            =ROW(),=SUM(1+1)*cmd|' /C calc'!A0,=COLUMN()
            =ROW(),+SUM(1+1)*cmd|' /C calc'!A0,=COLUMN()
            =ROW(),-SUM(1+1)*cmd|' /C calc'!A0,=COLUMN()
            EOF;
        $reader = new CsvReader();
        $spreadsheet = $reader->loadSpreadsheetFromString($data);
        $sheet = $spreadsheet->getActiveSheet();
        $writer = new CsvWriter($spreadsheet);
        $writer->setMaxCells(40)
            ->setPreCalculateFormulas(false)
            ->setLineEnding("\n")
            ->setEnclosureRequired(false);
        ob_start();
        $writer->save('php://output');
        $data = ob_get_contents();
        ob_end_clean();
        $expected = <<<EOF
            =ROW(), @SUM(1+1)*cmd|' /C calc'!A0,=COLUMN()
            =ROW(), =SUM(1+1)*cmd|' /C calc'!A0,=COLUMN()
            =ROW(), +SUM(1+1)*cmd|' /C calc'!A0,=COLUMN()
            =ROW(), -SUM(1+1)*cmd|' /C calc'!A0,=COLUMN()
            
            EOF;
        self::assertSame($expected, $data);
        $spreadsheet->disconnectWorksheets();
    }
}
