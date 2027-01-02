<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\Financial;

class YieldTest extends AllSetupTeardown
{
    #[\PHPUnit\Framework\Attributes\DataProvider('providerYIELD')]
    public function testYIELD(mixed $expectedResult, mixed ...$args): void
    {
        $this->runTestCase('YIELD', $expectedResult, $args);
    }

    public static function providerYIELD(): array
    {
        return require 'tests/data/Calculation/Financial/YIELD.php';
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('providerBasis')]
    public function testYieldIsTheInverseOfPrice(int $basis): void
    {
        $sheet = $this->getSheet();
        $row = 0;
        foreach ([1, 2, 4] as $frequency) {
            foreach ([0, 0.0001, 0.065, 0.3, 2.5] as $yield) {
                ++$row;
                $sheet->getCell("A$row")->setValue("=PRICE(DATE(2008,2,15),DATE(2037,11,30),0.0575,$yield,100,$frequency,$basis)");
                $sheet->getCell("B$row")->setValue("=YIELD(DATE(2008,2,15),DATE(2037,11,30),0.0575,A$row,100,$frequency,$basis)");
                self::assertEqualsWithDelta($yield, $sheet->getCell("B$row")->getCalculatedValue(), 1.0e-12, "frequency $frequency");
            }
        }
    }

    public static function providerBasis(): array
    {
        return [[0], [1], [2], [3], [4]];
    }
}
