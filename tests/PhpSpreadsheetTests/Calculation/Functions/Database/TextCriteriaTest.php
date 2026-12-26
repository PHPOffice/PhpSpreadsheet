<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\Database;

use PHPUnit\Framework\Attributes\DataProvider;

class TextCriteriaTest extends SetupTeardownDatabases
{
    private const DATABASE = [
        ['Name', 'Qty'],
        ['Apple', 5],
        ['Apple Pie', 7],
        ['apple', 2],
        ['Banana', 10],
        ['Pineapple', 20],
        ["Red\nApple", 40],
        [-3, 80],
    ];

    #[DataProvider('providerTextCriteria')]
    public function testTextCriteria(int $expectedResult, string $criterion): void
    {
        $this->prepareWorksheetWithFormula('DSUM', self::DATABASE, 'Qty', [['Name'], [$criterion]]);

        $result = $this->getSheet()->getCell(self::RESULT_CELL)->getCalculatedValue();
        self::assertEqualsWithDelta($expectedResult, $result, 1.0e-12);
    }

    /** @return array<string, array{int, string}> */
    public static function providerTextCriteria(): array
    {
        return [
            'plain text means begins with' => [14, 'Apple'],
            'equals sign means exact' => [7, '=Apple'],
            'wildcard also means begins with' => [7, 'A*Pi'],
            'leading wildcard crosses line breaks' => [74, '*Apple'],
            'surrounding wildcards cross line breaks' => [74, '*Apple*'],
            'wildcard with equals sign is exact' => [0, '=A*Pi'],
            'not equal is unchanged' => [157, '<>Apple'],
            'text does not match a number' => [0, '-'],
        ];
    }

    #[DataProvider('providerConditionalFunctions')]
    public function testConditionalFunctionsStillMatchExactly(int $expectedResult, string $formula): void
    {
        $sheet = $this->getSheet();
        $sheet->fromArray(self::DATABASE);
        $sheet->getCell('D1')->setValue($formula);

        self::assertEquals($expectedResult, $sheet->getCell('D1')->getCalculatedValue());
    }

    /** @return array<string, array{int, string}> */
    public static function providerConditionalFunctions(): array
    {
        return [
            'COUNTIF' => [2, '=COUNTIF(A2:A8,"Apple")'],
            'COUNTIFS' => [2, '=COUNTIFS(A2:A8,"Apple",B2:B8,">0")'],
            'SUMIF' => [7, '=SUMIF(A2:A8,"Apple",B2:B8)'],
            'SUMIFS' => [7, '=SUMIFS(B2:B8,A2:A8,"Apple",B2:B8,">0")'],
            'AVERAGEIF' => [7, '=AVERAGEIF(A2:A8,"Apple",B2:B8)*2'],
            'AVERAGEIFS' => [5, '=AVERAGEIFS(B2:B8,A2:A8,"Apple",B2:B8,">3")'],
            'MAXIFS' => [5, '=MAXIFS(B2:B8,A2:A8,"Apple")'],
            'MINIFS' => [2, '=MINIFS(B2:B8,A2:A8,"Apple")'],
        ];
    }

    public function testLongCriteriaList(): void
    {
        $database = [['Name', 'Qty']];
        $criteria = [['Name']];
        for ($i = 1; $i <= 150; ++$i) {
            $name = str_pad("Item {$i} ", 20, 'z');
            $database[] = [$name, 1];
            $criteria[] = [$name];
        }
        $this->prepareWorksheetWithFormula('DSUM', $database, 'Qty', $criteria);

        self::assertEquals(150, $this->getSheet()->getCell(self::RESULT_CELL)->getCalculatedValue());
    }

    #[DataProvider('providerErrorCells')]
    public function testErrorCellsAreNotText(int $expectedResult, string $criterion): void
    {
        $database = [['Name', 'Qty'], ['Apple', 5], ['#N/A', 7], ['#DIV/0!', 2], ['#hashtag', 10]];
        $this->prepareWorksheetWithFormula('DSUM', $database, 'Qty', [['Name'], [$criterion]]);

        self::assertEquals($expectedResult, $this->getSheet()->getCell(self::RESULT_CELL)->getCalculatedValue());
    }

    /** @return array<string, array{int, string}> */
    public static function providerErrorCells(): array
    {
        return [
            'any text' => [15, '*'],
            'one character or more' => [15, '?'],
            'text beginning with a number sign' => [10, '#'],
        ];
    }
}
