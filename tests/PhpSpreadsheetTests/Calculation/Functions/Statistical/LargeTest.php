<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\Statistical;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;

class LargeTest extends AllSetupTeardown
{
    #[\PHPUnit\Framework\Attributes\DataProvider('providerLARGE')]
    public function testLARGE(mixed $expectedResult, mixed ...$args): void
    {
        $this->runTestCaseReference('LARGE', $expectedResult, ...$args);
    }

    public static function providerLARGE(): array
    {
        return require 'tests/data/Calculation/Statistical/LARGE.php';
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('providerLARGEArrayEntry')]
    public function testLARGEArrayEntry(mixed $expectedResult, string $formula): void
    {
        $sheet = $this->getSheet();
        $sheet->fromArray([[7, 1], [3, 2], [9, 3], [1, null], [8, null]]);
        $sheet->getCell('D1')->setValue($formula);
        self::assertEquals($expectedResult, $sheet->getCell('D1')->getCalculatedValue());
    }

    public static function providerLARGEArrayEntry(): array
    {
        return [
            'entries in a row' => [24, '=SUM(LARGE(A1:A5,{1,2,3}))'],
            'entries in a column' => [24, '=SUM(LARGE(A1:A5,{1;2;3}))'],
            'entries in a range' => [24, '=SUMPRODUCT(LARGE(A1:A5,B1:B3))'],
        ];
    }

    public function testLARGEArrayEntryKeepsShape(): void
    {
        $sheet = $this->getSheet();
        Calculation::getInstance($this->getSpreadsheet())->setInstanceArrayReturnType(Calculation::RETURN_ARRAY_AS_ARRAY);
        $sheet->fromArray([[7], [3], [9], [1], [8]]);
        $sheet->getCell('D1')->setValue('=LARGE(A1:A5,{1,2;3,4})');
        self::assertSame([[9, 8], [7, 3]], $sheet->getCell('D1')->getCalculatedValue());
    }
}
