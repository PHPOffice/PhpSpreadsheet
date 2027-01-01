<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation;

use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Table;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class StructuredReferenceOtherSheetTest extends TestCase
{
    private Spreadsheet $spreadsheet;

    protected function setUp(): void
    {
        $this->spreadsheet = new Spreadsheet();
        $data = $this->spreadsheet->getActiveSheet();
        $data->setTitle('Data');
        $data->fromArray([['rate', 'fee'], [7, 9], ['=A2+1', '=Calc!B2+1']]);
        $table = new Table('A1:B3', 'One');
        $table->setShowTotalsRow(true);
        $data->addTable($table);

        $calc = $this->spreadsheet->createSheet();
        $calc->setTitle('Calc');
        $calc->fromArray([[1, 2], [100, 200], [1000, 2000]]);
    }

    protected function tearDown(): void
    {
        $this->spreadsheet->disconnectWorksheets();
        unset($this->spreadsheet);
    }

    #[DataProvider('formulaProvider')]
    public function testFormulaOnOtherSheet(int|string $expected, string $formula): void
    {
        $sheet = $this->spreadsheet->getSheetByNameOrThrow('Calc');
        $sheet->setCellValue('D5', $formula);
        self::assertSame($expected, $sheet->getCell('D5')->getCalculatedValue());
    }

    #[DataProvider('formulaProvider')]
    public function testFormulaOnTableSheet(int|string $expected, string $formula): void
    {
        $sheet = $this->spreadsheet->getSheetByNameOrThrow('Data');
        $sheet->setCellValue('D5', $formula);
        self::assertSame($expected, $sheet->getCell('D5')->getCalculatedValue());
    }

    /** @return array<string, array{int|string, string}> */
    public static function formulaProvider(): array
    {
        return [
            'single data cell' => [7, '=One[rate]'],
            'function argument' => [7, '=SUM(One[rate])'],
            'headers' => ['rate', '=One[[#Headers],[rate]]'],
            'totals' => [8, '=One[[#Totals],[rate]]'],
            'two references' => [63, '=One[rate]*One[fee]'],
            'formula cell referring to the other sheet' => [1407, '=One[[#Totals],[fee]]*One[rate]'],
            'several cells' => [16, '=SUM(One[[#Data],[rate]:[fee]])'],
        ];
    }

    #[DataProvider('sheetNameProvider')]
    public function testSheetNameNeedingQuotes(string $sheetName): void
    {
        $this->spreadsheet->getSheetByNameOrThrow('Data')->setTitle($sheetName);
        $sheet = $this->spreadsheet->getSheetByNameOrThrow('Calc');
        $sheet->setCellValue('D5', '=One[rate]*One[fee]');
        self::assertSame(63, $sheet->getCell('D5')->getCalculatedValue());
    }

    /** @return array<string, array{string}> */
    public static function sheetNameProvider(): array
    {
        return [
            'space' => ['My Data'],
            'apostrophe' => ["Year's Data"],
            'exclamation mark' => ['Data!'],
        ];
    }

    public function testHiddenHeaders(): void
    {
        $this->spreadsheet->getTableByName('One')?->setShowHeaderRow(false);
        $sheet = $this->spreadsheet->getSheetByNameOrThrow('Calc');
        $sheet->setCellValue('D5', '=One[[#Headers],[rate]]');
        self::assertSame(ExcelError::REF(), $sheet->getCell('D5')->getCalculatedValue());
    }
}
