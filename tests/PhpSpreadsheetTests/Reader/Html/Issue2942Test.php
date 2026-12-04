<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Html;

use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Reader\Html;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

class Issue2942Test extends TestCase
{
    public function testLoadFromString(): void
    {
        $content = '<table><tbody><tr><td>éàâèî</td></tr></tbody></table>';
        $reader = new Html();
        $spreadsheet = $reader->loadFromString($content);
        $sheet = $spreadsheet->getActiveSheet();
        self::assertSame('éàâèî', $sheet->getCell('A1')->getValue());
        $spreadsheet->disconnectWorksheets();
    }

    public function testLoadFromFile(): void
    {
        $file = 'tests/data/Reader/HTML/utf8chars.html';
        $reader = new Html();
        $spreadsheet = $reader->loadSpreadsheetFromFile($file);
        $sheet = $spreadsheet->getActiveSheet();
        self::assertSame('Test Utf-8 characters voilà', $sheet->getTitle());
        self::assertSame('éàâèî', $sheet->getCell('A1')->getValue());
        self::assertSame('αβγδε', $sheet->getCell('B1')->getValue());
        self::assertSame('𐐁𐐂𐐃 & だけち', $sheet->getCell('A2')->getValue());
        self::assertSame('אבגדה', $sheet->getCell('B2')->getValue());
        self::assertSame('𪔀𪔁𪔂', $sheet->getCell('C2')->getValue());
        self::assertSame('᠐᠑᠒', $sheet->getCell('A3')->getValue());
        self::assertSame('അആ', $sheet->getCell('B3')->getValue());
        self::assertSame('กขฃ', $sheet->getCell('C3')->getValue());
        self::assertSame('✀✐✠', $sheet->getCell('D3')->getValue());
        $spreadsheet->disconnectWorksheets();
    }

    public function testLoadFromStringExtendFailure(): void
    {
        $this->expectException(ReaderException::class);
        $this->expectExceptionMessage('Failed to load content ');
        $content = '<table><tbody><tr><td>éàâèî</td></tr></tbody></table>';
        $reader = new HtmlExtend();
        $reader->loadFromString($content);
    }

    public function testInfo(): void
    {
        $file = 'tests/data/Reader/HTML/utf8chars.charset.html';
        $reader = new Html();
        $info = $reader->listWorksheetInfo($file);
        self::assertCount(1, $info);
        $info0 = $info[0];
        self::assertSame('Test Utf-8 characters voilà', $info0['worksheetName']);
        self::assertSame('D', $info0['lastColumnLetter']);
        self::assertSame(3, $info0['lastColumnIndex']);
        self::assertSame(7, $info0['totalRows']);
        self::assertSame(4, $info0['totalColumns']);
        $names = $reader->listWorksheetNames($file);
        self::assertCount(1, $names);
        self::assertSame('Test Utf-8 characters voilà', $names[0]);

        // Following ignored, just make sure it's executable.
        $reader->setLoadSheetsOnly([$names[0]]);
        $spreadsheet = $reader->load($file);
        $sheet = $spreadsheet->getActiveSheet();
        self::assertSame('✀✐✠', $sheet->getCell('D3')->getValue());
        $spreadsheet->disconnectWorksheets();
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testLoadFromStringWithFrenchLocale(): void
    {
        $originalLocale = setlocale(LC_ALL, '0');

        if (!setlocale(LC_ALL, 'fr_FR.UTF-8', 'fra_fra.utf8')) {
            self::markTestSkipped('Unable to set locale for testing.');
        }

        try {
            $content = '<table><tr><td>éàâèî  voilà&nbsp;fin</td></tr></table>';

            $reader = new Html();
            $spreadsheet = $reader->loadFromString($content);
            $sheet = $spreadsheet->getActiveSheet();

            self::assertSame(
                "éàâèî voilà\u{00A0}fin",
                $sheet->getCell('A1')->getValue()
            );

            $spreadsheet->disconnectWorksheets();
        } finally {
            if (is_string($originalLocale)) {
                setlocale(LC_ALL, $originalLocale);
            }
        }
    }
}
