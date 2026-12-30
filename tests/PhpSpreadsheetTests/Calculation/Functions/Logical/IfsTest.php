<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\Logical;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;
use PHPUnit\Framework\Attributes\DataProvider;

class IfsTest extends AllSetupTeardown
{
    #[DataProvider('providerIFS')]
    public function testIFS(mixed $expectedResult, mixed ...$args): void
    {
        $this->runTestCase('IFS', $expectedResult, ...$args);
    }

    public static function providerIFS(): array
    {
        return require 'tests/data/Calculation/Logical/IFS.php';
    }

    #[DataProvider('providerIfsArray')]
    public function testIfsArray(array $expectedResult, string $bool1, string $argument1, string $bool2, string $argument2): void
    {
        $calculation = Calculation::getInstance();

        $formula = "=IFS($bool1, {" . "$argument1}, $bool2, {" . "$argument2})";
        $result = $calculation->calculateFormula($formula);
        self::assertSame($expectedResult, $result);
    }

    public static function providerIfsArray(): array
    {
        return [
            'array return first item' => [
                [[1, 2, 3]],
                'true',
                '1, 2, 3',
                'true',
                '4, 5, 6',
            ],
            'array return second item' => [
                [[4, 5, 6]],
                'false',
                '1, 2, 3',
                'true',
                '4, 5, 6',
            ],
        ];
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
            'cell condition fallback empty cell' => [0, '=IFS(A1="",1,TRUE,B1)'],
            'cell condition matched empty cell' => [0, '=IFS(A1="x",B1)'],
            'literal condition empty cell' => [0, '=IFS(TRUE,B1)'],
        ];
    }

    public function testEmptyBranchInLargerFormula(): void
    {
        $sheet = $this->getSheet();
        $sheet->setCellValue('A1', 1);
        $sheet->setCellValue('C1', '=IFS(A1=1,B1)&""');
        self::assertSame('', $sheet->getCell('C1')->getCalculatedValue());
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
            'range condition with range branch' => [18, '=SUM(IFS(A1:A3>0,B1:B3,TRUE,0))'],
            'four range arguments' => [60, '=SUM(IFS(A1:A3>1,B1:B3,A1:A3>0,C1:C3))'],
            'multiple conditions and range branches' => [36, '=SUM(IFS(B1:B3>6,C1:C3,B1:B3>5,B1:B3,TRUE,0))'],
            'single cell condition with array branches' => [18, '=SUM(IFS(A1,B1:B3,TRUE,C1:C2))'],
            'unselected shorter branch does not taint result' => [18, '=SUM(IFS(A1:A3>0,B1:B3,A1:A3>0,C1:C2))'],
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
            'range condition with range branch' => [[[5], [6], [7]], '=IFS(A1:A3>0,B1:B3,TRUE,0)'],
            'multiple conditions and range branches' => [[[0], [6], [30]], '=IFS(B1:B3>6,C1:C3,B1:B3>5,B1:B3,TRUE,0)'],
            'column condition with 2D matrix branch' => [[[5, 10], [6, 20]], '=IFS(A1:A2>0,B1:C2,TRUE,0)'],
        ];
    }

    public function testRangeConditionMismatchedSelectedBranch(): void
    {
        $this->getSpreadsheet()->returnArrayAsArray();
        $sheet = $this->getSheet();
        $sheet->fromArray([
            [1, 5, 10],
            [1, 6, 20],
            [1, 7, 30],
        ]);
        $sheet->setCellValue('E1', '=IFS(A1:A3>1,B1:B3,A1:A3>0,C1:C2)');
        self::assertSame(
            [[10], [20], [ExcelError::NA()]],
            $sheet->getCell('E1')->getCalculatedValue()
        );
    }

    public function testRangeConditionPropagatesOnlyReachedErrors(): void
    {
        $this->getSpreadsheet()->returnArrayAsArray();
        $sheet = $this->getSheet();
        $sheet->fromArray([
            [1, 5, '=1/0'],
            [0, 6, '=1/0'],
            [1, 7, 1],
        ], null, 'A1', true);
        $sheet->setCellValue('E1', '=IFS(A1:A3>0,B1:B3,C1:C3>0,99)');
        self::assertSame(
            [[5], [ExcelError::DIV0()], [7]],
            $sheet->getCell('E1')->getCalculatedValue()
        );
    }
}
