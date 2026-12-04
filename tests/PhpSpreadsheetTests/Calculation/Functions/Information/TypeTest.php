<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\Information;

use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;
use PhpOffice\PhpSpreadsheet\Calculation\Information\Value;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\TestCase;

class TypeTest extends TestCase
{
    public function testTypeNoArgument(): void
    {
        $result = Value::type();
        self::assertSame(1, $result);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('providerTYPE')]
    public function testTYPE(int $expectedResult, mixed $value): void
    {
        $result = Value::type($value);
        self::assertSame($expectedResult, $result);
    }

    public static function providerTYPE(): array
    {
        return require 'tests/data/Calculation/Information/TYPE.php';
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('providerHashPrefixedText')]
    public function testTYPEOfHashPrefixedTextCell(string $text): void
    {
        $worksheet = (new Spreadsheet())->getActiveSheet();
        $worksheet->getCell('A1')->setValueExplicit($text, DataType::TYPE_STRING);
        $worksheet->setCellValue('B1', '=TYPE(A1)');

        self::assertSame(2, $worksheet->getCell('B1')->getCalculatedValue());
    }

    public static function providerHashPrefixedText(): array
    {
        return [['#'], ['#hashtag'], ['#N/A text']];
    }

    public function testTYPEOfErrorCell(): void
    {
        $worksheet = (new Spreadsheet())->getActiveSheet();
        $worksheet->getCell('A1')->setValueExplicit(ExcelError::NA(), DataType::TYPE_ERROR);
        $worksheet->setCellValue('B1', '=TYPE(A1)');

        self::assertSame(16, $worksheet->getCell('B1')->getCalculatedValue());
    }
}
