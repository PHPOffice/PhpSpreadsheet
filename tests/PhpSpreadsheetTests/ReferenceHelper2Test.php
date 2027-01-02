<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests;

use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;
use PhpOffice\PhpSpreadsheet\ReferenceHelper;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ReferenceHelper2Test extends TestCase
{
    public function testNoClone(): void
    {
        $this->expectException(SpreadsheetException::class);
        $this->expectExceptionMessage('Cloning a Singleton');
        $referenceHelper = ReferenceHelper::getInstance();
        $x = clone $referenceHelper;
        $x->updateFormulaReferences();
    }

    public function testRenamedWorksheetInFormula(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet1 = $spreadsheet->getActiveSheet();
        $referenceHelper = ReferenceHelper::getInstance();
        $referenceHelper->updateNamedFormulae($spreadsheet); // no-op
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Sheet2');
        $title2 = $sheet2->getTitle();
        $sheet2->getCell('A1')->setValue(10);
        $sheet2->getCell('A2')->setValue(20);
        $sheet3 = $spreadsheet->createSheet();
        $sheet3->setTitle('Sheet3');
        $title3 = $sheet3->getTitle();
        $sheet3->getCell('A1')->setValue(30);
        $sheet3->getCell('A2')->setValue(40);
        $sheet1->getCell('A1')->setValue("=$title2!A1");
        $sheet1->getCell('A2')->setValue("='$title2'!A2");
        $sheet1->getCell('B1')->setValue("=$title3!A1");
        $sheet1->getCell('B2')->setValue("='$title3'!A2");
        $newTitle2 = 'renamedSheet2';
        $sheet2->setTitle($newTitle2);
        self::assertSame("=$newTitle2!A1", $sheet1->getCell('A1')->getValue());
        self::assertSame("='$newTitle2'!A2", $sheet1->getCell('A2')->getValue());
        self::assertSame("=$title3!A1", $sheet1->getCell('B1')->getValue());
        self::assertSame("='$title3'!A2", $sheet1->getCell('B2')->getValue());
        self::assertSame([[10, 30], [20, 40]], $sheet1->toArray(null, true, false));
        $spreadsheet->disconnectWorksheets();
    }

    #[DataProvider('renamedWorksheetProvider')]
    public function testRenamedWorksheetKeepsFormulaValid(string $oldTitle, string $newTitle, string $formula, string $expected, int|string $value): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Main');
        $renamed = $spreadsheet->createSheet();
        $renamed->setTitle($oldTitle);
        $renamed->getCell('A1')->setValue(5);
        $other = $spreadsheet->createSheet();
        $other->setTitle('MyData');
        $other->getCell('A1')->setValue(7);
        $sheet->getCell('B1')->setValue($formula);
        $renamed->setTitle($newTitle);
        self::assertSame($expected, $sheet->getCell('B1')->getValue());
        self::assertSame($value, $sheet->getCell('B1')->getCalculatedValue());
        $spreadsheet->disconnectWorksheets();
    }

    /** @return array<string, array{string, string, string, string, int|string}> */
    public static function renamedWorksheetProvider(): array
    {
        return [
            'new title has a space' => ['Data', 'Q1 Report', '=Data!A1+Data!$A$1', "='Q1 Report'!A1+'Q1 Report'!\$A\$1", 10],
            'new title looks like a cell' => ['Data', 'Q1', '=SUM(Data!A:A)', "=SUM('Q1'!A:A)", 5],
            'new title is a number' => ['Data', '2026', '=SUM(Data!A1:A2)', "=SUM('2026'!A1:A2)", 5],
            'new title has an apostrophe' => ['Data', "Bob's", '=Data!A1', "='Bob''s'!A1", 5],
            'old title has an apostrophe' => ["Bob's", 'Renamed', "='Bob''s'!A1", "='Renamed'!A1", 5],
            'other case' => ['Data', 'Renamed', '=data!A1', '=Renamed!A1', 5],
            'another title ends with the old one' => ['Data', 'Renamed', '=MyData!A1+Data!A1', '=MyData!A1+Renamed!A1', 12],
            'string literal' => ['Data', 'Renamed', '="Data!A1 "&Data!A1', '="Data!A1 "&Renamed!A1', 'Data!A1 5'],
        ];
    }
}
