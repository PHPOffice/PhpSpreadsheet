<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\Logical;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;
use PhpOffice\PhpSpreadsheet\Worksheet\Table;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use PHPUnit\Framework\Attributes\DataProvider;

class IfTest extends AllSetupTeardown
{
    #[DataProvider('providerIF')]
    public function testIF(mixed $expectedResult, mixed ...$args): void
    {
        $this->runTestCase('IF', $expectedResult, ...$args);
    }

    public static function providerIF(): array
    {
        return require 'tests/data/Calculation/Logical/IF.php';
    }

    public function testUnlikeTypes(): void
    {
        $sheet = $this->getSheet();
        $sheet->setCellValue('A1', '=IF("something" > 0, TRUE, FALSE)');
        self::assertTrue($sheet->getCell('A1')->getCalculatedValue());
    }

    /** @return array<string, array{mixed, string}> */
    public static function providerArrayCondition(): array
    {
        return [
            'SUM of IF' => [15, '=SUM(IF(A1:A4>3,A1:A4,0))'],
            'COUNT of IF with empty string' => [2, '=COUNT(IF(A1:A4>3,A1:A4,""))'],
            'SUMPRODUCT of IF' => [15, '=SUMPRODUCT(IF(A1:A4>3,A1:A4,0))'],
            'SUM of IFS' => [15, '=SUM(IFS(A1:A4>3,A1:A4,TRUE,0))'],
            'IF returns array' => [[[0], [1], [1], [0]], '=IF(A1:A4>3,1,0)'],
            'IF with empty cell false branch' => [[[0], [5], [10], [0]], '=IF(A1:A4>3,A1:A4,B1)'],
            'IF with array condition omitted false branch' => [[[false], [5], [10], [false]], '=IF(A1:A4>3,A1:A4)'],
            'IFS returns array' => [[[0], [1], [1], [0]], '=IFS(A1:A4>3,1,TRUE,0)'],
            'IFS with empty cell branch' => [[[1], [0], [0], [1]], '=IFS(A1:A4>3,B1,TRUE,1)'],
            'IFS without match' => [[['#N/A'], [5], [10], ['#N/A']], '=IFS(A1:A4>3,A1:A4)'],
        ];
    }

    #[DataProvider('providerArrayCondition')]
    public function testArrayCondition(mixed $expected, string $formula): void
    {
        $spreadsheet = $this->getSpreadsheet();
        $spreadsheet->returnArrayAsArray();
        $sheet = $this->getSheet();
        $sheet->fromArray([[1], [5], [10], [2]], null, 'A1');
        $sheet->getCell('C1')->setValue($formula);
        $result = $sheet->getCell('C1')->getCalculatedValue();
        self::assertSame($expected, $result);
    }

    #[DataProvider('providerEmptyCellBranch')]
    public function testEmptyCellBranch(mixed $expected, string $formula): void
    {
        $sheet = $this->getSheet();
        $sheet->setCellValue('A1', 'x');
        $sheet->setCellValue('C1', $formula);
        self::assertSame($expected, $sheet->getCell('C1')->getCalculatedValue());
    }

    /** @return array<string, array{mixed, string}> */
    public static function providerEmptyCellBranch(): array
    {
        return [
            'cell condition false branch empty cell' => [0, '=IF(A1="","",B1)'],
            'literal false branch empty cell' => [0, '=IF(FALSE,"",B1)'],
            'cell condition true branch empty cell' => [0, '=IF(A1="x",B1,"")'],
            'cell condition omitted false branch' => [false, '=IF(A1="","")'],
        ];
    }

    #[DataProvider('providerEmptyBranchInLargerFormula')]
    public function testEmptyBranchInLargerFormula(mixed $expected, string $formula): void
    {
        $sheet = $this->getSheet();
        $sheet->setCellValue('A1', 1);
        $sheet->setCellValue('C1', $formula);
        self::assertSame($expected, $sheet->getCell('C1')->getCalculatedValue());
    }

    /** @return array<string, array{mixed, string}> */
    public static function providerEmptyBranchInLargerFormula(): array
    {
        return [
            'true branch concatenated' => ['', '=IF(A1=1,B1,"x")&""'],
            'true branch compared with empty string' => [true, '=IF(A1=1,B1,"x")=""'],
            'false branch concatenated' => ['', '=IF(A1=2,"x",B1)&""'],
        ];
    }

    #[DataProvider('providerEmptyCellCondition')]
    public function testEmptyCellCondition(mixed $expected, string $formula): void
    {
        $sheet = $this->getSheet();
        $sheet->setCellValue('A1', 1);
        $sheet->setCellValue('H1', 1);
        $sheet->setCellValue('C1', $formula);
        self::assertSame($expected, $sheet->getCell('C1')->getCalculatedValue());
    }

    #[DataProvider('providerEmptyCellCondition')]
    public function testEmptyCellConditionArrayMode(mixed $expected, string $formula): void
    {
        $this->getSpreadsheet()->returnArrayAsArray();
        $sheet = $this->getSheet();
        $sheet->setCellValue('A1', 1);
        $sheet->setCellValue('H1', 1);
        $sheet->setCellValue('C1', $formula);
        self::assertSame($expected, $sheet->getCell('C1')->getCalculatedValue());
    }

    /** @return array<string, array{mixed, string}> */
    public static function providerEmptyCellCondition(): array
    {
        return [
            'empty cell' => ['no', '=IF(B1,"yes","no")'],
            'empty cell no false branch' => [false, '=IF(B1,"yes")'],
            'empty cell with empty false branch' => [0, '=IF(B1,"yes",)'],
            'range of empty cells' => [0, '=SUM(IF(B1:B3,1,0))'],
            'range with empty cells' => [1, '=SUM(IF(A1:A3,1,0))'],
            'lookup returns empty cell' => [0, '=IF(VLOOKUP(1,H1:I1,2,FALSE),"yes",)'],
            'empty arguments in true branch' => [5, '=IF(B1,SUM(1,,2,,3),5)'],
            'empty arguments in false branch' => [6, '=IF(VLOOKUP(1,H1:I1,2,FALSE),5,SUM(1,,2,,3))'],
            'omitted condition' => [0, '=IF(,1,0)'],
            'non-empty cell' => ['yes', '=IF(A1,"yes","no")'],
        ];
    }

    #[DataProvider('providerStructuredReferenceCondition')]
    public function testStructuredReferenceCondition(mixed $expected, string $formula): void
    {
        $sheet = $this->getSheet();
        $sheet->fromArray([['one', 'zero', 'empty', 'result'], [1, 0, null, null]], null, 'A1', true);
        $sheet->addTable(new Table('A1:D2', 'Table1'));
        $sheet->setCellValue('D2', $formula);
        self::assertSame($expected, $sheet->getCell('D2')->getCalculatedValue());
    }

    /** @return array<string, array{mixed, string}> */
    public static function providerStructuredReferenceCondition(): array
    {
        return [
            'true with empty true branch' => [0, '=IF(Table1[[#This Row],[one]],,"no")'],
            'false with empty false branch' => [0, '=IF(Table1[[#This Row],[zero]],"yes",)'],
            'empty cell with empty true branch' => ['no', '=IF(Table1[[#This Row],[empty]],,"no")'],
            'empty cell with empty false branch' => [0, '=IF(Table1[[#This Row],[empty]],"yes",)'],
        ];
    }

    #[DataProvider('providerRangeConditionWithRangeBranches')]
    public function testRangeConditionWithRangeBranches(mixed $expected, string $formula): void
    {
        $sheet = $this->getSheet();
        $sheet->fromArray([
            [1, 5, 10],
            [1, 6, 20],
            [1, 7, 30],
        ]);
        $sheet->setCellValue('E1', $formula);
        self::assertSame($expected, $sheet->getCell('E1')->getCalculatedValue());
    }

    #[DataProvider('providerRangeConditionWithRangeBranches')]
    public function testRangeConditionWithRangeBranchesArrayMode(mixed $expected, string $formula): void
    {
        $this->getSpreadsheet()->returnArrayAsArray();
        $sheet = $this->getSheet();
        $sheet->fromArray([
            [1, 5, 10],
            [1, 6, 20],
            [1, 7, 30],
        ]);
        $sheet->setCellValue('E1', $formula);
        self::assertSame($expected, $sheet->getCell('E1')->getCalculatedValue());
    }

    /** @return array<string, array{mixed, string}> */
    public static function providerRangeConditionWithRangeBranches(): array
    {
        return [
            'range true branch' => [18, '=SUM(IF(A1:A3>0,B1:B3,0))'],
            'range false branch' => [60, '=SUM(IF(A1:A3>1,0,C1:C3))'],
            'both branches are ranges' => [18, '=SUM(IF(A1:A3>0,B1:B3,C1:C3))'],
            'mixed condition with range true branch' => [50, '=SUM(IF(B1:B3>5,C1:C3,0))'],
            'mixed condition with both branches as ranges' => [55, '=SUM(IF(B1:B3>5,C1:C3,B1:B3))'],
            'shifted row range branch with empty cell' => [13, '=SUM(IF(A1:A3>0,B2:B4,0))'],
            'row vectors across different rows' => [27, '=SUM(IF(A1:C1>2,A2:C2,A3:C3))'],
            '2D matrices across different columns' => [30, '=SUM(IF(A1:B2>2,B1:C2,0))'],
            'mismatched unselected false branch' => [18, '=SUM(IF(A1:A3>0,B1:B3,C1:C2))'],
            'single cell condition with mismatched branches' => [18, '=SUM(IF(A1,B1:B3,C1:C2))'],
            'nested IF with range conditions' => [50, '=SUM(IF(A1:A3>0,IF(B1:B3>5,C1:C3,0),0))'],
        ];
    }

    #[DataProvider('providerRangeConditionArrayResult')]
    public function testRangeConditionArrayResult(mixed $expected, string $formula): void
    {
        $this->getSpreadsheet()->returnArrayAsArray();
        $sheet = $this->getSheet();
        $sheet->fromArray([
            [1, 5, 10],
            [1, 6, 20],
            [1, 7, 30],
        ]);
        $sheet->setCellValue('E1', $formula);
        self::assertSame($expected, $sheet->getCell('E1')->getCalculatedValue());
    }

    /** @return array<string, array{mixed, string}> */
    public static function providerRangeConditionArrayResult(): array
    {
        return [
            'range true branch' => [[[5], [6], [7]], '=IF(A1:A3>0,B1:B3,0)'],
            'range false branch' => [[[10], [20], [30]], '=IF(A1:A3>1,0,C1:C3)'],
            'both branches are ranges' => [[[5], [6], [7]], '=IF(A1:A3>0,B1:B3,C1:C3)'],
            'mixed condition with range true branch' => [[[0], [20], [30]], '=IF(B1:B3>5,C1:C3,0)'],
            'mixed condition with both branches as ranges' => [[[5], [20], [30]], '=IF(B1:B3>5,C1:C3,B1:B3)'],
            'column condition with 2D matrix branch' => [[[5, 10], [6, 20]], '=IF(A1:A2>0,B1:C2,0)'],
            'column and row vectors broadcast' => [[[10, 20], [200, 200]], '=IF({TRUE;FALSE},{10,20},{100;200})'],
            'mismatched unselected false branch' => [[[5], [6], [7]], '=IF(A1:A3>0,B1:B3,C1:C2)'],
            'range of empty cells in selected branch' => [[[0], [0], [0]], '=IF(A1:A3>0,D1:D3,1)'],
            'single cell range condition selects branch without broadcasting' => [[[5], [6], [7]], '=IF(A1:A1,B1:B3,C1:C2)'],
            'array literal condition with range branches' => [[[5], [20], [7]], '=IF({TRUE;FALSE;TRUE},B1:B3,C1:C3)'],
        ];
    }

    public function testRangeConditionIgnoresUnselectedBranchErrors(): void
    {
        $this->getSpreadsheet()->returnArrayAsArray();
        $sheet = $this->getSheet();
        $sheet->fromArray([
            [0, 10],
            [1, 20],
            [2, 30],
        ], null, 'A1', true);
        $sheet->setCellValue('D1', '=IF(A1:A3>0,B1:B3/A1:A3,0)');
        $sheet->setCellValue('E1', '=SUM(IF(A1:A3>0,B1:B3/A1:A3,0))');

        self::assertSame([[0], [20], [15]], $sheet->getCell('D1')->getCalculatedValue());
        self::assertSame(35, $sheet->getCell('E1')->getCalculatedValue());
    }

    public function testRangeConditionPropagatesElementError(): void
    {
        $this->getSpreadsheet()->returnArrayAsArray();
        $sheet = $this->getSheet();
        $sheet->fromArray([
            [1, 5, 10],
            ['=1/0', 6, 20],
            [0, 7, 30],
        ], null, 'A1', true);
        $sheet->setCellValue('E1', '=IF(A1:A3,B1:B3,C1:C3)');

        self::assertSame([[5], [ExcelError::DIV0()], [30]], $sheet->getCell('E1')->getCalculatedValue());
    }

    public function testBareRangeConditionIsNotPruned(): void
    {
        $sheet = $this->getSheet();
        $sheet->fromArray([
            [true, 5, 10],
            [true, 6, 20],
            [false, 7, 30],
        ], null, 'A1', true);
        $sheet->setCellValue('E1', '=SUM(IF(A1:A3,B1:B3,C1:C3))');
        $sheet->setCellValue('E2', '=SUM(IF(A1:A3,B1:B3,0))');

        self::assertSame(41, $sheet->getCell('E1')->getCalculatedValue());
        self::assertSame(11, $sheet->getCell('E2')->getCalculatedValue());
    }

    public function testSingleCellConditionWithoutBranchPruning(): void
    {
        $spreadsheet = $this->getSpreadsheet();
        Calculation::getInstance($spreadsheet)->disableBranchPruning();
        $sheet = $this->getSheet();
        $sheet->fromArray([
            [1, 5, 10],
            [0, 6, 20],
            [1, 7, 30],
        ], null, 'A1', true);
        $sheet->setCellValue('E1', '=SUM(IF(A1,B1:B3,C1:C2))');
        $sheet->setCellValue('E2', '=SUM(IF(A2,B1:B3,C1:C2))');

        self::assertSame(18, $sheet->getCell('E1')->getCalculatedValue());
        self::assertSame(30, $sheet->getCell('E2')->getCalculatedValue());
    }

    #[DataProvider('providerRangeConditionMismatchedDimensions')]
    public function testRangeConditionMismatchedDimensions(mixed $expected, string $formula): void
    {
        $this->getSpreadsheet()->returnArrayAsArray();
        $sheet = $this->getSheet();
        $sheet->fromArray([
            [1, 5, 10],
            [1, 6, 20],
            [1, 7, 30],
        ]);
        $sheet->setCellValue('E1', $formula);
        self::assertSame($expected, $sheet->getCell('E1')->getCalculatedValue());
    }

    /** @return array<string, array{mixed, string}> */
    public static function providerRangeConditionMismatchedDimensions(): array
    {
        return [
            'shorter selected false branch produces NA' => [[[10], [20], [ExcelError::NA()]], '=IF(A1:A3>1,B1:B3,C1:C2)'],
            'shorter condition than branch produces NA' => [[[5], [6], [ExcelError::NA()]], '=IF(A1:A2>0,B1:B3,0)'],
        ];
    }

    public function testSaveXlsxWithThreeRangeIfFormula(): void
    {
        $spreadsheet = $this->getSpreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            [1, 5, 10],
            [1, 6, 20],
            [1, 7, 30],
        ]);
        $sheet->setCellValue('E1', '=SUM(IF(A1:A3>0,B1:B3,C1:C3))');

        $writer = new XlsxWriter($spreadsheet);
        $stream = fopen('php://memory', 'r+b');
        self::assertIsResource($stream);
        $writer->save($stream);
        fclose($stream);

        self::assertSame(18, $sheet->getCell('E1')->getCalculatedValue());
    }
}
