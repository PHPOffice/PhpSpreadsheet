<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Style;

use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NumberFormatMultiplePercentGroupsTest extends TestCase
{
    /**
     * Expected values are what Excel itself displays for 0.5 (reported in review of this change).
     */
    #[DataProvider('providerFormats')]
    public function testMoreThanOneDigitGroup(string $format, string $expected): void
    {
        self::assertSame($expected, NumberFormat::toFormattedString(0.5, $format));
    }

    /** @return array<string, array{string, string}> */
    public static function providerFormats(): array
    {
        return [
            'two groups share the digits' => ['0 0%', '5 0%'],
            'groups around percent' => ['0%0', '5%0'],
            'two percents scale twice, later point is literal' => ['0.0%-0.0%', '5000.0%-0.0%'],
            'single group unchanged' => ['0.00%', '50.00%'],
            'two percents' => ['0.0%%', '5000.0%%'],
        ];
    }
}
