<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class UnionWithSheetNameTest extends TestCase
{
    #[DataProvider('providerUnion')]
    public function testUnion(int $expectedResult, string $formula): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data');
        $sheet->fromArray([[1, 10], [2, 20], [3, 30], [4, 40], [5, 50]]);
        $sheet->setCellValue('D1', $formula);
        $comma = $spreadsheet->createSheet()->setTitle("Bob's sales, 2026");
        $comma->fromArray([[100], [200], [300], [400]]);
        $spreadsheet->createSheet()->setTitle('Übersicht')->fromArray([[1000], [2000], [3000]]);

        self::assertSame($expectedResult, $sheet->getCell('D1')->getCalculatedValue());
        $spreadsheet->disconnectWorksheets();
    }

    public function testCommaInString(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', '="See ((B2,B3)) and ""(C4,C5)"" here"');
        $sheet->setCellValue('A2', '=LEN("((B2,B3))")');
        self::assertSame('See ((B2,B3)) and "(C4,C5)" here', $sheet->getCell('A1')->getCalculatedValue());
        self::assertSame(9, $sheet->getCell('A2')->getCalculatedValue());
        $spreadsheet->disconnectWorksheets();
    }

    /** @return array<string, array{int, string}> */
    public static function providerUnion(): array
    {
        return [
            'no sheet name' => [12, '=SUM((A1:A2,A4:A5))'],
            'cells' => [5, '=SUM((Data!A1,Data!A4))'],
            'ranges' => [12, '=SUM((Data!A1:A2,Data!A4:A5))'],
            'absolute ranges' => [12, '=SUM((Data!$A$1:$A$2,Data!$A$4:$A$5))'],
            'spaces around the comma' => [12, '=SUM((Data!A1:A2 , Data!A4:A5))'],
            '3 ranges' => [102, '=SUM((Data!A1:A2,Data!A4:A5,Data!B4:B5))'],
            'sheet name at both ends' => [12, '=SUM((Data!A1:Data!A2,Data!A4:Data!A5))'],
            'sheet name in the first range only' => [12, '=SUM((Data!A1:A2,A4:A5))'],
            'another argument after the union' => [17, '=SUM((Data!A1:A2,Data!A4:A5),5)'],
            'RANK' => [4, '=RANK(3,(Data!A1:A3,Data!B1:B3))'],
            'quoted sheet name' => [12, "=SUM(('Data'!A1:A2,'Data'!A4:A5))"],
            'quoted sheet name with a comma' => [700, "=SUM(('Bob''s sales, 2026'!A1:A2,'Bob''s sales, 2026'!A4))"],
            'sheet name with a letter outside of ASCII' => [6000, '=SUM((Übersicht!A1:A2,Übersicht!A3:A3))'],
        ];
    }
}
