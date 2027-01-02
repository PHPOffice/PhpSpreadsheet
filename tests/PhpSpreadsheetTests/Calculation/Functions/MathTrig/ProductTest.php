<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\MathTrig;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;

class ProductTest extends AllSetupTeardown
{
    #[\PHPUnit\Framework\Attributes\DataProvider('providerPRODUCT')]
    public function testPRODUCT(mixed $expectedResult, mixed ...$args): void
    {
        $sheet = $this->getSheet();
        $row = 0;
        foreach ($args as $arg) {
            ++$row;
            $sheet->getCell("A$row")->setValue($arg);
        }
        $sheet->getCell('B1')->setValue("=PRODUCT(A1:A$row)");
        $result = $sheet->getCell('B1')->getCalculatedValue();
        self::assertEqualsWithDelta($expectedResult, $result, 1E-12);
    }

    public static function providerPRODUCT(): array
    {
        return require 'tests/data/Calculation/MathTrig/PRODUCT.php';
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('providerPRODUCTCellArguments')]
    public function testPRODUCTCellArguments(mixed $expectedResult, string $formula, string $arrayReturnType): void
    {
        Calculation::getInstance($this->getSpreadsheet())->setInstanceArrayReturnType($arrayReturnType);
        $sheet = $this->getSheet();
        $sheet->fromArray([['Factor', 5], ['N/A', 7], [2, true]]);
        $sheet->getCell('D1')->setValue($formula);
        self::assertEquals($expectedResult, $sheet->getCell('D1')->getCalculatedValue());
    }

    public static function providerPRODUCTCellArguments(): array
    {
        $formulas = [
            'text and booleans in a range are ignored' => [70, '=PRODUCT(A1:B3)'],
            'text in a single cell is ignored' => [14, '=PRODUCT(A2,B2,A3)'],
            'no number at all' => [0, '=PRODUCT(A1:A2)'],
            'text typed as an argument is an error' => [ExcelError::VALUE(), '=PRODUCT("N/A",A3)'],
            'subtotal of a column with text' => [2, '=SUBTOTAL(6,A1:A3)'],
        ];
        $cases = [];
        foreach ([Calculation::RETURN_ARRAY_AS_VALUE, Calculation::RETURN_ARRAY_AS_ARRAY] as $arrayReturnType) {
            foreach ($formulas as $name => [$expectedResult, $formula]) {
                $cases["$name, $arrayReturnType"] = [$expectedResult, $formula, $arrayReturnType];
            }
        }

        return $cases;
    }
}
