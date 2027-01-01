<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Writer\Html;

use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Shared\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Writer\Html;
use PhpOffice\PhpSpreadsheet\Writer\Pdf\Dompdf;
use PhpOffice\PhpSpreadsheet\Writer\Pdf\Mpdf;
use PhpOffice\PhpSpreadsheet\Writer\Pdf\Tcpdf;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZipArchive;

/**
 * A PDF library renders an SVG image, and an SVG can point to other files and URLs.
 * The PDF writers therefore get only raster images from a workbook.
 */
class PdfImageTypesTest extends TestCase
{
    private const SVG = '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="8" height="8">'
        . '<image xlink:href="http://example.invalid/x.png" width="8" height="8"/></svg>';

    private string $file = '';

    protected function tearDown(): void
    {
        if ($this->file !== '' && file_exists($this->file)) {
            unlink($this->file);
        }
        $this->file = '';
    }

    /**
     * A workbook with one picture and a background image.
     * The content of both is replaced in the file, as an attacker can do.
     */
    private function loadWorkbook(string $content): Spreadsheet
    {
        $png = 'tests/data/Writer/XLSX/backgroundtest.png';
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'x');
        $sheet->setBackgroundImage((string) file_get_contents($png));
        $drawing = new Drawing();
        $drawing->setPath($png);
        $drawing->setCoordinates('B2');
        $drawing->setWorksheet($sheet);
        $this->file = File::temporaryFilename();
        (new XlsxWriter($spreadsheet))->save($this->file);
        $spreadsheet->disconnectWorksheets();

        $zip = new ZipArchive();
        self::assertTrue($zip->open($this->file));
        for ($i = 0; $i < $zip->numFiles; ++$i) {
            $entry = (string) $zip->getNameIndex($i);
            if (str_starts_with($entry, 'xl/media/')) {
                $zip->addFromString($entry, $content);
            }
        }
        $zip->close();

        return (new XlsxReader())->load($this->file);
    }

    /** @return array<string, array{class-string<Html>}> */
    public static function providerPdfWriters(): array
    {
        return [
            'Mpdf' => [Mpdf::class],
            'Dompdf' => [Dompdf::class],
            'Tcpdf' => [Tcpdf::class],
        ];
    }

    /** @param class-string<Html> $writerClass */
    #[DataProvider('providerPdfWriters')]
    public function testPdfWriterSkipsSvg(string $writerClass): void
    {
        $spreadsheet = $this->loadWorkbook(self::SVG);
        $writer = new $writerClass($spreadsheet);
        $html = $writer->generateHtmlAll();
        self::assertStringNotContainsString('image/svg', $html);
        self::assertStringNotContainsString(base64_encode(self::SVG), $html);
        self::assertStringContainsString('src="data:,"', $html, 'the picture is still in the table');
        $spreadsheet->disconnectWorksheets();
    }

    /** @param class-string<Html> $writerClass */
    #[DataProvider('providerPdfWriters')]
    public function testPdfWriterKeepsPng(string $writerClass): void
    {
        $spreadsheet = $this->loadWorkbook((string) file_get_contents('tests/data/Writer/XLSX/backgroundtest.png'));
        $writer = new $writerClass($spreadsheet);
        $html = $writer->generateHtmlAll();
        self::assertStringContainsString('src="data:image/png;base64,', $html);
        if ($writerClass !== Tcpdf::class) { // Tcpdf writer has no sheet background
            self::assertStringContainsString('background-image:url(data:image/png;base64,', $html);
        }
        $spreadsheet->disconnectWorksheets();
    }

    public function testHtmlWriterKeepsSvg(): void
    {
        $spreadsheet = $this->loadWorkbook(self::SVG);
        $html = (new Html($spreadsheet))->generateHtmlAll();
        self::assertStringContainsString('src="data:image/svg+xml;base64,' . base64_encode(self::SVG) . '"', $html);
        $spreadsheet->disconnectWorksheets();
    }
}
