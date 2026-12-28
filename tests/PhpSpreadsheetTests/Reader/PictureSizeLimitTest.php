<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader;

use PhpOffice\PhpSpreadsheet\Reader\BaseReader;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Reader\Ods as OdsReader;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Shared\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\HeaderFooter;
use PhpOffice\PhpSpreadsheet\Worksheet\HeaderFooterDrawing;
use PhpOffice\PhpSpreadsheet\Writer\Ods as OdsWriter;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ZipArchive;

class PictureSizeLimitTest extends TestCase
{
    private const PICTURE = 'tests/data/Writer/XLSX/blue_square.png';
    private const LIMIT = 200000;
    private const PADDED_SIZE = 300000;

    private string $file = '';

    protected function tearDown(): void
    {
        if ($this->file !== '') {
            unlink($this->file);
            $this->file = '';
        }
    }

    /** @return array<string, array{string}> */
    public static function providerPictures(): array
    {
        return [
            'Xlsx drawing with one anchor' => ['oneCell'],
            'Xlsx drawing with two anchors' => ['twoCell'],
            'Xlsx comment background' => ['comment'],
            'Xlsx header' => ['header'],
            'Xlsx picture in cell' => ['inCell'],
            'Ods drawing' => ['ods'],
        ];
    }

    #[DataProvider('providerPictures')]
    public function testPictureOverLimit(string $kind): void
    {
        $reader = $this->createFile($kind);
        $this->expectException(ReaderException::class);
        $this->expectExceptionMessage('expands to ' . self::PADDED_SIZE . ' bytes, over the limit');
        $reader->setMaxLength(self::LIMIT)->load($this->file);
    }

    #[DataProvider('providerPictures')]
    public function testPictureWithinLimit(string $kind): void
    {
        $spreadsheet = $this->createFile($kind)->setMaxLength(self::PADDED_SIZE)->load($this->file);
        $sheet = $spreadsheet->getActiveSheet();
        $drawing = match ($kind) {
            'comment' => $sheet->getComment('A1')->getBackgroundImage(),
            'header' => array_values($sheet->getHeaderFooter()->getImages())[0],
            'inCell' => $sheet->getInCellDrawingCollection()[0],
            default => $sheet->getDrawingCollection()[0],
        };
        self::assertInstanceOf(Drawing::class, $drawing);
        self::assertSame(self::PADDED_SIZE, strlen((string) $drawing->getContents()));
        $spreadsheet->disconnectWorksheets();
    }

    /**
     * The zip directory gives a small size, but the member expands to more.
     */
    public function testPictureWithFalseSize(): void
    {
        $falseSize = 1000;
        $reader = $this->createFile('oneCell');
        $data = str_replace(pack('V', self::PADDED_SIZE), pack('V', $falseSize), (string) file_get_contents($this->file), $count);
        self::assertGreaterThan(0, $count);
        file_put_contents($this->file, $data);

        $spreadsheet = $reader->setMaxLength(self::LIMIT)->load($this->file);
        $drawing = $spreadsheet->getActiveSheet()->getDrawingCollection()[0];
        self::assertInstanceOf(Drawing::class, $drawing);
        self::assertSame($falseSize, strlen((string) $drawing->getContents()));
        $spreadsheet->disconnectWorksheets();
    }

    /**
     * Save a file with a picture, then add bytes to the end of the picture.
     */
    private function createFile(string $kind): BaseReader
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $drawing = ($kind === 'header') ? new HeaderFooterDrawing() : new Drawing();
        $drawing->setName('picture');
        $drawing->setPath(self::PICTURE);
        if ($kind === 'comment') {
            $sheet->getComment('A1')->setBackgroundImage($drawing);
        } elseif ($drawing instanceof HeaderFooterDrawing) {
            $sheet->getHeaderFooter()->addImage($drawing, HeaderFooter::IMAGE_HEADER_LEFT);
            $sheet->getHeaderFooter()->setOddHeader('&L&G');
        } elseif ($kind === 'inCell') {
            $sheet->setCellValue('A1', $drawing);
        } else {
            $drawing->setCoordinates('A1');
            if ($kind === 'twoCell') {
                $drawing->setCoordinates2('C3');
            }
            $drawing->setWorksheet($sheet);
        }

        $this->file = File::temporaryFilename();
        $writer = ($kind === 'ods') ? new OdsWriter($spreadsheet) : new XlsxWriter($spreadsheet);
        $writer->save($this->file);
        $spreadsheet->disconnectWorksheets();

        $zip = new ZipArchive();
        self::assertTrue($zip->open($this->file));
        $padded = 0;
        for ($i = 0; $i < $zip->numFiles; ++$i) {
            $name = (string) $zip->getNameIndex($i);
            if (preg_match('~^(xl/media|Pictures|media)/.+~', $name) === 1) {
                $zip->addFromString($name, str_pad((string) $zip->getFromName($name), self::PADDED_SIZE, "\0"));
                ++$padded;
            }
        }
        $zip->close();
        self::assertGreaterThan(0, $padded);

        return ($kind === 'ods') ? new OdsReader() : new XlsxReader();
    }
}
