<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\Logical;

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
}
