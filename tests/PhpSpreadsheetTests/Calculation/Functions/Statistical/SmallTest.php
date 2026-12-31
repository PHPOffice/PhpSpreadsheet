<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\Statistical;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;

class SmallTest extends AllSetupTeardown
{
    #[\PHPUnit\Framework\Attributes\DataProvider('providerSMALL')]
    public function testSMALL(mixed $expectedResult, mixed $values, mixed $position): void
    {
        $this->runTestCaseReference('SMALL', $expectedResult, $values, $position);
    }

    public static function providerSMALL(): array
    {
        return require 'tests/data/Calculation/Statistical/SMALL.php';
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('providerSMALLArrayEntry')]
    public function testSMALLArrayEntry(mixed $expectedResult, string $formula): void
    {
        $sheet = $this->getSheet();
        $sheet->fromArray([[7, 1], [3, 2], [9, 3], [1, null], [8, null]]);
        $sheet->getCell('D1')->setValue($formula);
        self::assertEquals($expectedResult, $sheet->getCell('D1')->getCalculatedValue());
    }

    public static function providerSMALLArrayEntry(): array
    {
        return [
            'entries in a row' => [11, '=SUM(SMALL(A1:A5,{1,2,3}))'],
            'entries in a column' => [11, '=SUM(SMALL(A1:A5,{1;2;3}))'],
            'entries in a range' => [11, '=SUMPRODUCT(SMALL(A1:A5,B1:B3))'],
        ];
    }

    public function testSMALLArrayEntryKeepsShape(): void
    {
        $sheet = $this->getSheet();
        Calculation::getInstance($this->getSpreadsheet())->setInstanceArrayReturnType(Calculation::RETURN_ARRAY_AS_ARRAY);
        $sheet->fromArray([[7], [3], [9], [1], [8]]);
        $sheet->getCell('D1')->setValue('=SMALL(A1:A5,{1,2;3,4})');
        self::assertSame([[1, 3], [7, 8]], $sheet->getCell('D1')->getCalculatedValue());
    }
}
