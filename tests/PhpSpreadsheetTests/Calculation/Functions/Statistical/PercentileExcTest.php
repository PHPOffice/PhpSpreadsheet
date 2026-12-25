<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\Statistical;

use PhpOffice\PhpSpreadsheet\Cell\DataType;

class PercentileExcTest extends AllSetupTeardown
{
    #[\PHPUnit\Framework\Attributes\DataProvider('providerPERCENTILEEXC')]
    public function testPERCENTILEEXC(mixed $expectedResult, mixed ...$args): void
    {
        $this->runTestCaseReference('PERCENTILE.EXC', $expectedResult, ...$args);
    }

    public static function providerPERCENTILEEXC(): array
    {
        return require 'tests/data/Calculation/Statistical/PERCENTILE_EXC.php';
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
            'only numbers count' => [1.0, '=PERCENTILE.EXC(A1:A7,0.25)'],
            'error in data' => ['#DIV/0!', '=PERCENTILE.EXC(A1:A8,0.25)'],
            'error in k' => ['#DIV/0!', '=PERCENTILE.EXC(A1:A7,A8)'],
            'empty k' => ['#NUM!', '=PERCENTILE.EXC(A1:A7,A4)'],
            'array constant' => [2.5, '=PERCENTILE.EXC({1,2,3,4},0.5)'],
        ];
    }
}
