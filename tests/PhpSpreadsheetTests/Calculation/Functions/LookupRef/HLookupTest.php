<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\LookupRef;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\NamedRange;
use PHPUnit\Framework\Attributes\DataProvider;

class HLookupTest extends AllSetupTeardown
{
    /** @param mixed[] $values */
    #[DataProvider('providerHLOOKUP')]
    public function testHLOOKUP(mixed $expectedResult, mixed $lookup, array $values, mixed $rowIndex, ?bool $rangeLookup = null): void
    {
        $this->setArrayAsValue();
        $sheet = $this->getSheet();
        $maxRow = 0;
        $maxCol = 0;
        $maxColLetter = 'A';
        $row = 0;
        foreach ($values as $rowValues) {
            ++$row;
            ++$maxRow;
            $col = 0;
            if (!is_array($rowValues)) {
                $rowValues = [$rowValues];
            }
            foreach ($rowValues as $cellValue) {
                ++$col;
                $colLetter = Coordinate::stringFromColumnIndex($col);
                if ($col > $maxCol) {
                    $maxCol = $col;
                    $maxColLetter = $colLetter;
                }
                if ($cellValue !== null) {
                    $sheet->getCell("$colLetter$row")->setValue($cellValue);
                }
            }
        }

        $boolArg = self::parseRangeLookup($rangeLookup);
        $sheet->getCell('ZZ8')->setValue($lookup);
        if (is_array($rowIndex)) {
            $sheet->fromArray($rowIndex, null, 'ZZ10', true);
            $indexarg = 'ZZ10:ZZ' . (string) (9 + count($rowIndex));
        } else {
            $sheet->getCell('ZZ10')->setValue($rowIndex);
            $indexarg = 'ZZ10';
        }
        $sheet->getCell('ZZ1')->setValue("=HLOOKUP(ZZ8, A1:$maxColLetter$maxRow, $indexarg$boolArg)");
        self::assertEquals($expectedResult, $sheet->getCell('ZZ1')->getCalculatedValue());
    }

    private static function parseRangeLookup(?bool $rangeLookup): string
    {
        if ($rangeLookup === null) {
            return '';
        }

        return $rangeLookup ? ', true' : ', false';
    }

    public static function providerHLOOKUP(): array
    {
        return require 'tests/data/Calculation/LookupRef/HLOOKUP.php';
    }

    #[DataProvider('providerHLookupNamedRange')]
    public function testHLookupNamedRange(string $expectedResult, string $cellAddress): void
    {
        $lookupData = [
            ['Rating', 1, 2, 3, 4],
            ['Level', 'Poor', 'Average', 'Good', 'Excellent'],
        ];
        $formData = [
            ['Category', 'Rating', 'Level'],
            ['Service', 2, '=HLOOKUP(C5,Lookup_Table,2,FALSE)'],
            ['Quality', 3, '=HLOOKUP(C6,Lookup_Table,2,FALSE)'],
            ['Value', 4, '=HLOOKUP(C7,Lookup_Table,2,FALSE)'],
            ['Cleanliness', 3, '=HLOOKUP(C8,Lookup_Table,2,FALSE)'],
        ];

        $worksheet = $this->getSheet();
        $worksheet->fromArray($lookupData, null, 'F4');
        $worksheet->fromArray($formData, null, 'B4');

        $this->getSpreadsheet()->addNamedRange(new NamedRange('Lookup_Table', $worksheet, '=$G$4:$J$5'));

        $result = $worksheet->getCell($cellAddress)->getCalculatedValue();
        self::assertEquals($expectedResult, $result);
    }

    public static function providerHLookupNamedRange(): array
    {
        return [
            ['Average', 'D5'],
            ['Good', 'D6'],
            ['Excellent', 'D7'],
            ['Good', 'D8'],
        ];
    }

    #[DataProvider('providerHLookupArray')]
    public function testHLookupArray(array $expectedResult, string $values, string $database, string $index): void
    {
        $calculation = Calculation::getInstance();

        $formula = "=HLOOKUP({$values}, {$database}, {$index}, false)";
        $result = $calculation->calculateFormula($formula);
        self::assertSame($expectedResult, $result);
    }

    public static function providerHLookupArray(): array
    {
        return [
            'row vector #1' => [
                [[4, 9]],
                '{"Axles", "Bolts"}',
                '{"Axles", "Bearings", "Bolts"; 4, 4, 9; 5, 7, 10; 6, 8, 11}',
                '2',
            ],
            'row vector #2' => [
                [[5, 7]],
                '{"Axles", "Bearings"}',
                '{"Axles", "Bearings", "Bolts"; 4, 4, 9; 5, 7, 10; 6, 8, 11}',
                '3',
            ],
            'row/column vectors' => [
                [[4, 9], [5, 10]],
                '{"Axles", "Bolts"}',
                '{"Axles", "Bearings", "Bolts"; 4, 4, 9; 5, 7, 10; 6, 8, 11}',
                '{2; 3}',
            ],
            'issue 3561' => [
                [[8, 9, 8]],
                '6',
                '{1,6,11;2,7,12;3,8,13;4,9,14;5,10,15}',
                '{3,4,3}',
            ],
        ];
    }

    #[DataProvider('providerWildcards')]
    public function testWildcards(mixed $expectedResult, string $lookupValue, string $rangeLookup = 'FALSE'): void
    {
        $sheet = $this->getSheet();
        $rows = [
            ['Apple Juice', 10],
            ['Banana Split', 20],
            ['Banana Bread', 30],
            ['What?', 40],
            ['5*', 50],
            ['a~b', 60],
            [123, 70],
            ['123', 80],
            [true, 90],
            [null, 100],
            ['=NA()', 110],
            ["Red\nGreen", 120],
            ['Green', 130],
        ];
        $sheet->fromArray(array_map(null, ...$rows), null, 'A1', true);
        $sheet->getCell('H1')->setValueExplicit('123', DataType::TYPE_STRING);

        $sheet->getCell('Z99')->setValue("=HLOOKUP($lookupValue,A1:M2,2,$rangeLookup)");
        self::assertSame($expectedResult, $sheet->getCell('Z99')->getCalculatedValue());
    }

    public static function providerWildcards(): array
    {
        return [
            'asterisk, first match' => [20, '"Ban*"'],
            'asterisk at the start' => [30, '"*bread"'],
            'question mark' => [10, '"?pple Juice"'],
            'question mark is one character' => ['#N/A', '"?ple Juice"'],
            'whole text must match' => ['#N/A', '"?anana"'],
            'case is ignored' => [20, '"bAN*"'],
            'escaped question mark' => [40, '"What~?"'],
            'escaped asterisk' => [50, '"5~*"'],
            'escaped asterisk is not a wildcard' => ['#N/A', '"Ban~*"'],
            'escaped tilde' => [60, '"a~~b"'],
            'numeric text but not the number' => [80, '"12?"'],
            'boolean and empty cells never match' => ['#N/A', '"?"'],
            'error cells never match' => ['#N/A', '"#N*"'],
            'wildcard matches a line break' => [120, '"red*green"'],
            'a single line of a text is not a match' => [130, '"Gree?"'],
            'no wildcards' => [30, '"banana bread"'],
            'approximate match has no wildcards' => ['#N/A', '"*"', 'TRUE'],
        ];
    }

    public function testWildcardInLiteralArray(): void
    {
        $sheet = $this->getSheet();
        $sheet->getCell('A1')->setValue('=HLOOKUP("B*",{"Apple","Banana";1,2},2,FALSE)');
        self::assertSame(2, $sheet->getCell('A1')->getCalculatedValue());
    }
}
