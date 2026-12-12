<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\Logical;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PHPUnit\Framework\Attributes\DataProvider;

class SwitchTest extends AllSetupTeardown
{
    #[DataProvider('providerSwitch')]
    public function testSWITCH(mixed $expectedResult, mixed ...$args): void
    {
        $this->runTestCase('SWITCH', $expectedResult, ...$args);
    }

    public static function providerSwitch(): array
    {
        return require 'tests/data/Calculation/Logical/SWITCH.php';
    }

    #[DataProvider('providerSwitchLiterals')]
    public function testSwitchLiterals(mixed $expectedResult, string $formula): void
    {
        $calculation = Calculation::getInstance();

        $result = $calculation->calculateFormula($formula);
        self::assertSame($expectedResult, $result);
    }

    public static function providerSwitchLiterals(): array
    {
        return [
            'number and boolean' => ['N', '=SWITCH(0.1,1,"one",TRUE,"t","N")'],
            'number and text' => ['N', '=SWITCH(1,"1","Y","N")'],
            'boolean and text' => ['N', '=SWITCH(TRUE,"TRUE","Y","N")'],
            'text without case' => ['Y', '=SWITCH("true","TRUE","Y","N")'],
            'numbers like =' => ['Y', '=SWITCH(0.1+0.2,0.3,"Y","N")'],
            'error in expression' => ['#DIV/0!', '=SWITCH(1/0,1/0,"Y","N")'],
            'error in value' => ['#N/A', '=SWITCH(1,2,"Y",NA(),"Z","N")'],
            'error after match' => ['Y', '=SWITCH(1,1,"Y",NA(),"Z","N")'],
        ];
    }

    #[DataProvider('providerSwitchArray')]
    public function testIfsArray(array $expectedResult, int $expression, int $value1, string $result1, int $value2, string $result2, string $default): void
    {
        $calculation = Calculation::getInstance();

        $formula = "=SWITCH($expression, $value1, {" . "$result1}, $value2, {" . "$result2}, {" . "$default})";
        $result = $calculation->calculateFormula($formula);
        self::assertSame($expectedResult, $result);
    }

    public static function providerSwitchArray(): array
    {
        return [
            'Array return' => [
                [[4, 5, 6]],
                2,
                1,
                '1, 2, 3',
                2,
                '4, 5, 6',
                '7, 8, 9',
            ],
            'Array return default' => [
                [[7, 8, 9]],
                3,
                1,
                '1, 2, 3',
                2,
                '4, 5, 6',
                '7, 8, 9',
            ],
        ];
    }
}
