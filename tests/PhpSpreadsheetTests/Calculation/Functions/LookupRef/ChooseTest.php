<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\LookupRef;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\Calculation\LookupRef;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ChooseTest extends TestCase
{
    #[DataProvider('providerCHOOSE')]
    public function testCHOOSE(mixed $expectedResult, mixed ...$args): void
    {
        $result = LookupRef\Selection::choose(...$args);
        self::assertEquals($expectedResult, $result);
    }

    public static function providerCHOOSE(): array
    {
        return require 'tests/data/Calculation/LookupRef/CHOOSE.php';
    }

    /** @param string[] $selections */
    #[DataProvider('providerChooseArray')]
    public function testChooseArray(array $expectedResult, string $values, array $selections): void
    {
        $calculation = Calculation::getInstance();

        $selections = implode(',', $selections);
        $formula = "=CHOOSE({$values}, {$selections})";
        $result = $calculation->calculateFormula($formula);
        self::assertSame($expectedResult, $result);
    }

    public static function providerChooseArray(): array
    {
        return [
            'row vector' => [
                [['Orange', 'Blue', 'Yellow']],
                '{2, 5, 3}',
                ['"Red"', '"Orange"', '"Yellow"', '"Green"', '"Blue"'],
            ],
        ];
    }

    #[DataProvider('providerChooseEmptyCell')]
    public function testChooseEmptyCell(int|float|string $expectedResult, string $formula): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('B1', 5);
        $sheet->setCellValue('D5', $formula);
        self::assertSame($expectedResult, $sheet->getCell('D5')->getCalculatedValue());
        $spreadsheet->disconnectWorksheets();
    }

    #[DataProvider('providerChooseEmptyCell')]
    public function testChooseEmptyCellArrayMode(int|float|string $expectedResult, string $formula): void
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->returnArrayAsArray();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('B1', 5);
        $sheet->setCellValue('D5', $formula);
        $result = $sheet->getCell('D5')->getCalculatedValue();
        while (is_array($result)) {
            $result = array_shift($result);
        }
        self::assertSame($expectedResult, $result);
        $spreadsheet->disconnectWorksheets();
    }

    /** @return array<string, array{float|int|string, string}> */
    public static function providerChooseEmptyCell(): array
    {
        return [
            'non-empty cell' => [6, '=CHOOSE(2,A1,B1)+1'],
            'empty cell as left operand' => [1, '=CHOOSE(1,A1,B1)+1'],
            'empty cell as right operand' => [1, '=1+CHOOSE(1,A1,B1)'],
            'empty cell as both operands' => [0, '=CHOOSE(1,A1,B1)+CHOOSE(1,A1,B1)'],
            'division by empty cell' => ['#DIV/0!', '=1/CHOOSE(1,A1,B1)'],
            'result used by ROUND' => [1.0, '=ROUND(CHOOSE(1,A1,B1)+1,0)'],
            'result used by IFERROR' => [0, '=IFERROR(CHOOSE(1,A1)*1,"e")'],
            'result used by IF' => [2, '=IF(CHOOSE(1,A1,B1)*1>0,1,2)'],
            'result used by SUM' => [1, '=SUM(CHOOSE(1,A1)+1)'],
            'range of empty cells' => [3, '=SUM(CHOOSE(1,A1:A3,B1)+1)'],
        ];
    }
}
