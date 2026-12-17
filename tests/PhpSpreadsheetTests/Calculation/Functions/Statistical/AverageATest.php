<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\Statistical;

use PhpOffice\PhpSpreadsheet\Cell\DataType;

class AverageATest extends AllSetupTeardown
{
    #[\PHPUnit\Framework\Attributes\DataProvider('providerAVERAGEA')]
    public function testAVERAGEA(mixed $expectedResult, mixed ...$args): void
    {
        $this->runTestCases('AVERAGEA', $expectedResult, ...$args);
    }

    public static function providerAVERAGEA(): array
    {
        return require 'tests/data/Calculation/Statistical/AVERAGEA.php';
    }

    public function testRangeWithEmptyAndTextCells(): void
    {
        $sheet = $this->getSheet();
        $sheet->fromArray([[10], [20], [null], ['abc'], [true]], null, 'B1', true);
        $sheet->getCell('B6')->setValueExplicit('30', DataType::TYPE_STRING);
        $sheet->setCellValue('A1', '=AVERAGEA(B1:B6)');
        self::assertSame(6.2, $sheet->getCell('A1')->getCalculatedValue());
    }
}
