<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\Statistical;

use PhpOffice\PhpSpreadsheet\Cell\DataType;

class PercentRankExcTest extends AllSetupTeardown
{
    #[\PHPUnit\Framework\Attributes\DataProvider('providerPERCENTRANKEXC')]
    public function testPERCENTRANKEXC(mixed $expectedResult, mixed ...$args): void
    {
        $this->runTestCaseReference('PERCENTRANK.EXC', $expectedResult, ...$args);
    }

    public static function providerPERCENTRANKEXC(): array
    {
        return require 'tests/data/Calculation/Statistical/PERCENTRANK_EXC.php';
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('providerCells')]
    public function testCells(float|string $expectedResult, string $formula): void
    {
        $sheet = $this->getSheet();
        // A1:A7 has three numbers; A8 has an error
        $sheet->fromArray([[1], [2], [3], [null], [true], ['text']], null, 'A1', true);
        $sheet->setCellValueExplicit('A7', '2', DataType::TYPE_STRING);
        $sheet->setCellValue('A8', '=1/0');
        $sheet->setCellValue('C1', $formula);

        $result = $sheet->getCell('C1')->getCalculatedValue();
        if (is_string($expectedResult)) {
            self::assertSame($expectedResult, $result);
        } else {
            self::assertEqualsWithDelta($expectedResult, $result, 1.0e-14);
        }
    }

    public static function providerCells(): array
    {
        return [
            'only numbers count' => [0.5, '=PERCENTRANK.EXC(A1:A7,2)'],
            'error in data' => ['#DIV/0!', '=PERCENTRANK.EXC(A1:A8,2)'],
            'error in value' => ['#DIV/0!', '=PERCENTRANK.EXC(A1:A7,A8)'],
            'empty value' => ['#N/A', '=PERCENTRANK.EXC(A1:A7,A4)'],
            'omitted significance' => [0.5, '=PERCENTRANK.EXC(A1:A7,2,)'],
            'truncated at twelve digits' => [0.990099009900, '=PERCENTRANK.EXC(SEQUENCE(100),100,12)'],
            'array constant' => [0.4, '=PERCENTRANK.EXC({1,2,3,4},2)'],
        ];
    }
}
