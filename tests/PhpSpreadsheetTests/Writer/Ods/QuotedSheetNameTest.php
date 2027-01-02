<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Writer\Ods;

use PhpOffice\PhpSpreadsheet\NamedFormula;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Ods\Formula;
use PhpOffice\PhpSpreadsheetTests\Functional\AbstractFunctional;
use PHPUnit\Framework\Attributes\DataProvider;

class QuotedSheetNameTest extends AbstractFunctional
{
    #[DataProvider('formulaProvider')]
    public function testConvertFormula(string $expected, string $formula): void
    {
        self::assertSame($expected, (new Formula([]))->convertFormula($formula));
    }

    public static function formulaProvider(): array
    {
        return [
            'one reference' => ['of:=[\'סה"כ\'.A1]', '=\'סה"כ\'!A1'],
            'two references' => ['of:=[\'סה"כ\'.A1]+[\'סה"כ\'.B1]', '=\'סה"כ\'!A1+\'סה"כ\'!B1'],
            'two double quotes in name' => ['of:=SUM([\'א"ב ג"ד\'.A1:.C1])', '=SUM(\'א"ב ג"ד\'!A1:C1)'],
            'apostrophe in name' => ['of:=[\'a"b\'\'c\'.A1]*[.B2]&"B2"', '=\'a"b\'\'c\'!A1*B2&"B2"'],
            'string literals' => [
                'of:=IF([\'סה"כ\'.A1]=1;"yes, ""A1""";"it\'s")&[\'סה"כ\'.B1]',
                '=IF(\'סה"כ\'!A1=1,"yes, ""A1""","it\'s")&\'סה"כ\'!B1',
            ],
            'apostrophe which does not belong to a name' => [
                'of:=SUM(Sales[\'#])&"it\'s A1"',
                '=SUM(Sales[\'#])&"it\'s A1"',
            ],
            'sheet name made of string literals and a table column' => [
                'of:=INDIRECT("\'"&INDEX(T[Item \'#];1)&"\'!A1")',
                '=INDIRECT("\'"&INDEX(T[Item \'#],1)&"\'!A1")',
            ],
        ];
    }

    public function testWriteAndReload(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $totals = $spreadsheet->createSheet();
        $totals->setTitle('סה"כ');
        $totals->fromArray([1, 2, 3]);
        $spreadsheet->addDefinedName(new NamedFormula('BOTH', $totals, '=\'סה"כ\'!$A$1+\'סה"כ\'!$B$1'));
        $formula = '=SUM(\'סה"כ\'!A1:C1)*\'סה"כ\'!B1';
        $sheet->setCellValue('A1', $formula);
        $sheet->setCellValue('A2', '=BOTH');

        $reloaded = $this->writeAndReload($spreadsheet, 'Ods');
        $spreadsheet->disconnectWorksheets();

        $sheet = $reloaded->getSheet(0);
        self::assertSame($formula, $sheet->getCell('A1')->getValue());
        self::assertSame(12, $sheet->getCell('A1')->getCalculatedValue());
        self::assertSame(3, $sheet->getCell('A2')->getCalculatedValue());
        $reloaded->disconnectWorksheets();
    }
}
