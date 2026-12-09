<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Writer\Xls;

use PhpOffice\PhpSpreadsheet\Writer\Xls\ColorNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ColorNormalizerTest extends TestCase
{
    #[DataProvider('colorProvider')]
    public function testVariantsOfOneColorShareOneKey(string $rgb): void
    {
        self::assertSame('C0C0C0', ColorNormalizer::normalize($rgb));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function colorProvider(): array
    {
        return [
            'lowercase' => ['c0c0c0'],
            'uppercase' => ['C0C0C0'],
            'mixed case' => ['c0C0c0'],
        ];
    }
}
