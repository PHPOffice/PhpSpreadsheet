<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Style;

use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NumberFormatMultiplePercentGroupsTest extends TestCase
{
    #[DataProvider('providerFormats')]
    public function testMoreThanOneDigitGroupDoesNotThrow(string $format, string $expected): void
    {
        self::assertSame($expected, NumberFormat::toFormattedString(0.5, $format));
    }

    /** @return array<string, array{string, string}> */
    public static function providerFormats(): array
    {
        return [
            'two groups' => ['0 0%', '50 50%'],
            'groups around percent' => ['0%0', '50%50'],
            'with decimals' => ['0.0%-0.0%', '50.0%-50.0%'],
            'single group unchanged' => ['0.00%', '50.00%'],
            'literal percent only' => ['0.0%%', '50.0%%'],
        ];
    }
}
