<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\Logical;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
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
}
