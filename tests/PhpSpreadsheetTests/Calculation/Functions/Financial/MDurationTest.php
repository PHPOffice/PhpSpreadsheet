<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\Financial;

class MDurationTest extends AllSetupTeardown
{
    #[\PHPUnit\Framework\Attributes\DataProvider('providerMDURATION')]
    public function testMDURATION(mixed $expectedResult, mixed ...$args): void
    {
        $this->runTestCase('MDURATION', $expectedResult, $args);
    }

    public static function providerMDURATION(): array
    {
        return require 'tests/data/Calculation/Financial/MDURATION.php';
    }
}
