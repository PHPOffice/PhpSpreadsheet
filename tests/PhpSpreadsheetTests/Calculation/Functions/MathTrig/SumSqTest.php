<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\MathTrig;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;

class SumSqTest extends AllSetupTeardown
{
    #[\PHPUnit\Framework\Attributes\DataProvider('providerSUMSQ')]
    public function testSUMSQ(mixed $expectedResult, mixed ...$args): void
    {
        $this->mightHaveException($expectedResult);
        $maxRow = 0;
        $funcArg = '';
        $sheet = $this->getSheet();
        foreach ($args as $arg) {
            ++$maxRow;
            $funcArg = "A1:A$maxRow";
            if ($arg !== null) {
                $sheet->getCell("A$maxRow")->setValue($arg);
            }
        }
        $sheet->getCell('B1')->setValue("=SUMSQ($funcArg)");
        $result = $sheet->getCell('B1')->getCalculatedValue();
        self::assertEqualsWithDelta($expectedResult, $result, 1E-12);
    }

    public static function providerSUMSQ(): array
    {
        return require 'tests/data/Calculation/MathTrig/SUMSQ.php';
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('providerSUMSQCellArguments')]
    public function testSUMSQCellArguments(mixed $expectedResult, string $formula, string $arrayReturnType): void
    {
        Calculation::getInstance($this->getSpreadsheet())->setInstanceArrayReturnType($arrayReturnType);
        $sheet = $this->getSheet();
        $sheet->fromArray([['Factor', 5], ['N/A', 7], [2, true]]);
        $sheet->getCell('D1')->setValue($formula);
        self::assertEquals($expectedResult, $sheet->getCell('D1')->getCalculatedValue());
    }

    public static function providerSUMSQCellArguments(): array
    {
        $formulas = [
            'text and booleans in a range are ignored' => [78, '=SUMSQ(A1:B3)'],
            'text in a single cell is ignored' => [53, '=SUMSQ(A2,B2,A3)'],
            'text typed as an argument is an error' => [ExcelError::VALUE(), '=SUMSQ("N/A",A3)'],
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
