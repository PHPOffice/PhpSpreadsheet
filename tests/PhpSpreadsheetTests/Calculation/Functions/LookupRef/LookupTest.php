<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\LookupRef;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;
use PhpOffice\PhpSpreadsheet\Calculation\LookupRef;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class LookupTest extends TestCase
{
    #[DataProvider('providerLOOKUP')]
    public function testLOOKUP(mixed $expectedResult, mixed ...$args): void
    {
        $result = LookupRef\Lookup::lookup(...$args);
        self::assertEquals($expectedResult, $result);
    }

    public static function providerLOOKUP(): array
    {
        return require 'tests/data/Calculation/LookupRef/LOOKUP.php';
    }

    #[DataProvider('providerLookupArray')]
    public function testLookupArray(array $expectedResult, string $values, string $lookup, string $return): void
    {
        $calculation = Calculation::getInstance();

        $formula = "=LOOKUP({$values}, {$lookup}, {$return})";
        $result = $calculation->calculateFormula($formula);
        self::assertSame($expectedResult, $result);
    }

    public static function providerLookupArray(): array
    {
        return [
            'row vector' => [
                [['Orange', 'Green', 'Red']],
                '{4.19, 5.77, 4.14}',
                '{4.14; 4.19; 5.17; 5.77; 6.39}',
                '{"Red"; "Orange"; "Yellow"; "Green"; "Blue"}',
            ],
        ];
    }

    #[DataProvider('providerLookupArrayForm')]
    public function testLookupArrayForm(mixed $expectedResult, string $arguments): void
    {
        $result = Calculation::getInstance()->calculateFormula("=LOOKUP({$arguments})");
        self::assertSame($expectedResult, $result);
    }

    public static function providerLookupArrayForm(): array
    {
        return [
            '2x2, first row' => [2, '1, {1,2;3,4}'],
            '2x2, last row' => [4, '3, {1,2;3,4}'],
            '2x2, between rows' => [2, '2, {1,2;3,4}'],
            '2x2, below smallest value' => [ExcelError::NA(), '0, {1,2;3,4}'],
            '1x2, first value' => [1, '1, {1,2}'],
            '1x2, last value' => [2, '2, {1,2}'],
            '2x3 searches first row' => [5, '2, {1,2,3;4,5,6}'],
            '3x2 searches first column' => [4, '3, {1,2;3,4;5,6}'],
            '2x1, first value' => [1, '1, {1;2}'],
            '2x1, last value' => [2, '2, {1;2}'],
            '1x1' => [1, '1, {1}'],
            '1x3' => [2, '2, {1,2,3}'],
            '3x1' => [2, '2, {1;2;3}'],
            '3x3 returns from last column' => [6, '4, {1,2,3;4,5,6;7,8,9}'],
            '4x3 returns from last column' => [6, '4, {1,2,3;4,5,6;7,8,9;10,11,12}'],
            '3x4 searches first row and returns from last' => [10, '2, {1,2,3,4;5,6,7,8;9,10,11,12}'],
            'array of lookup values' => [[[3, 6]], '{1,4}, {1,2,3;4,5,6;7,8,9}'],
            '1x2 with result vector' => [8, '1, {1,2}, {8,9}'],
            '2x1 with result vector' => [8, '1, {1;2}, {8;9}'],
        ];
    }

    public function testLookupArrayFormWithCellRange(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([[1, 2, 3, 4], [5, 6, 7, 8], [9, 10, 11, 12]], null, 'B2');
        $sheet->getCell('G1')->setValue('=LOOKUP(5,B2:D4)');
        $sheet->getCell('G2')->setValue('=LOOKUP(2,B2:E4)');
        $sheet->getCell('G3')->setValue('=LOOKUP(1,B2:B3)');

        self::assertSame(7, $sheet->getCell('G1')->getCalculatedValue());
        self::assertSame(10, $sheet->getCell('G2')->getCalculatedValue());
        self::assertSame(1, $sheet->getCell('G3')->getCalculatedValue());
        $spreadsheet->disconnectWorksheets();
    }

    public function testBoolsAsInt(): void
    {
        // issue 3396 not handling math operation for bool in array
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getCell('A59')->setValue('start');
        $sheet->getCell('B59')->setValue('end');
        $sheet->getCell('C59')->setValue('percent');
        $sheet->getCell('A60')->setValue('=DATEVALUE("1950-01-01")');
        $sheet->getCell('B60')->setValue('=DATEVALUE("2016-06-03")');
        $sheet->getCell('C60')->setValue(0.05);
        $sheet->getCell('A61')->setValue('=DATEVALUE("2016-06-04")');
        $sheet->getCell('B61')->setValue('=DATEVALUE("2021-01-05")');
        $sheet->getCell('C61')->setValue(0.08);
        $sheet->getCell('A62')->setValue('=DATEVALUE("2021-01-16")');
        $sheet->getCell('B62')->setValue('=DATEVALUE("2022-04-08")');
        $sheet->getCell('C62')->setValue(0.03);
        $sheet->getCell('A63')->setValue('=DATEVALUE("2022-04-09")');
        $sheet->getCell('B63')->setValue('=DATEVALUE("2500-12-31")');
        $sheet->getCell('C63')->setValue(0.04);

        $sheet->getCell('D5')->setValue(5);
        $sheet->getCell('E5')->setValue('=DATEVALUE("2023-01-01")');
        $sheet->getCell('D7')->setValue('=IF(E5<>"",LOOKUP(2,1/($A$60:$A$63<=E5)/($B$60:$B$63>=E5),$C$60:$C$63)*D5,"")');

        self::assertSame(0.2, $sheet->getCell('D7')->getCalculatedValue());
        $spreadsheet->disconnectWorksheets();
    }
}
