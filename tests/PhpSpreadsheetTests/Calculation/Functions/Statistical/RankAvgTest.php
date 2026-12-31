<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\Statistical;

use PhpOffice\PhpSpreadsheet\Cell\DataType;

class RankAvgTest extends AllSetupTeardown
{
    #[\PHPUnit\Framework\Attributes\DataProvider('providerRANKAVG')]
    public function testRANKAVG(mixed $expectedResult, mixed ...$args): void
    {
        $this->runTestCaseReference('RANK.AVG', $expectedResult, ...$args);
    }

    public static function providerRANKAVG(): array
    {
        return require 'tests/data/Calculation/Statistical/RANK_AVG.php';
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
            'only numbers count' => [2.0, '=RANK.AVG(2,A1:A7)'],
            'error in data' => ['#DIV/0!', '=RANK.AVG(2,A1:A8)'],
            'error in number' => ['#DIV/0!', '=RANK.AVG(A8,A1:A7)'],
            'empty number' => ['#N/A', '=RANK.AVG(A4,A1:A7)'],
            'empty order' => [1.0, '=RANK.AVG(3,A1:A7,A4)'],
            'omitted order' => [1.0, '=RANK.AVG(3,A1:A7,)'],
        ];
    }
}
