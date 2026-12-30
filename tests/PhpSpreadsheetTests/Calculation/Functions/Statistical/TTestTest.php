<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\Statistical;

class TTestTest extends AllSetupTeardown
{
    #[\PHPUnit\Framework\Attributes\DataProvider('providerTTEST')]
    public function testTTEST(mixed $expectedResult, mixed ...$args): void
    {
        $this->runTestCaseReference('TTEST', $expectedResult, ...$args);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('providerTTEST')]
    public function testTDotTEST(mixed $expectedResult, mixed ...$args): void
    {
        $this->runTestCaseReference('T.TEST', $expectedResult, ...$args);
    }

    public static function providerTTEST(): array
    {
        return require 'tests/data/Calculation/Statistical/TTEST.php';
    }

    public function testTextIsIgnoredInTwoSamples(): void
    {
        $sheet = $this->getSheet();
        $sheet->fromArray([[1, 32], [2, 64], [4, 'n/a'], [8, 128], [16, 256], ['n/a', 512]], null, 'A1', true);
        $sheet->getCell('C1')->setValue('=T.TEST(A1:A6,B1:B6,1,2)');
        $sheet->getCell('C2')->setValue('=T.TEST({1,2,4,8,16},{32,64,128,256,512},1,2)');

        self::assertEqualsWithDelta(
            $sheet->getCell('C2')->getCalculatedValue(),
            $sheet->getCell('C1')->getCalculatedValue(),
            1.0e-14
        );
    }
}
