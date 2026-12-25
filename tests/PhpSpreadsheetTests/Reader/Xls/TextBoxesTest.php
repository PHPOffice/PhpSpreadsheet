<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Xls;

use PhpOffice\PhpSpreadsheet\Reader\Xls;
use PHPUnit\Framework\TestCase;

class TextBoxesTest extends TestCase
{
    /**
     * 80 text boxes and then a picture. The drawing data is longer than 8224 bytes,
     * so its later parts are in CONTINUE records, right after those of the text boxes.
     */
    private const FILE = 'tests/data/Reader/XLS/textboxes.picture.xls';

    public function testPictureAfterManyTextBoxes(): void
    {
        $reader = new Xls();
        $spreadsheet = $reader->load(self::FILE);
        $sheet = $spreadsheet->getActiveSheet();

        self::assertSame('Below the boxes', $sheet->getCell('A1')->getValue());
        $drawings = $sheet->getDrawingCollection();
        self::assertCount(1, $drawings);
        self::assertSame('F3', $drawings[0]?->getCoordinates());

        $spreadsheet->disconnectWorksheets();
    }

    public function testReadDataOnly(): void
    {
        $reader = new Xls();
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load(self::FILE);
        $sheet = $spreadsheet->getActiveSheet();

        self::assertSame('Below the boxes', $sheet->getCell('A1')->getValue());
        self::assertCount(0, $sheet->getDrawingCollection());

        $spreadsheet->disconnectWorksheets();
    }
}
