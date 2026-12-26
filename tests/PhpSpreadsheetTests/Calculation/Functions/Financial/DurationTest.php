<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\Financial;

class DurationTest extends AllSetupTeardown
{
    #[\PHPUnit\Framework\Attributes\DataProvider('providerDURATION')]
    public function testDURATION(mixed $expectedResult, mixed ...$args): void
    {
        $this->runTestCase('DURATION', $expectedResult, $args);
    }

    public static function providerDURATION(): array
    {
        return require 'tests/data/Calculation/Financial/DURATION.php';
    }
}
