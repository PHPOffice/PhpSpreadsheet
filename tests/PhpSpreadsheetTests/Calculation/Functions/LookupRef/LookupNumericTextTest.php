<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\LookupRef;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PHPUnit\Framework\Attributes\DataProvider;

class LookupNumericTextTest extends AllSetupTeardown
{
    #[DataProvider('providerNumericText')]
    public function testNumericText(mixed $expectedResult, string $formula): void
    {
        $sheet = $this->getSheet();
        $codes = ['1.1', '1.10', '00123', '123', '1E2', '100'];
        foreach ($codes as $index => $code) {
            $sheet->setCellValueExplicit([1, $index + 1], $code, DataType::TYPE_STRING);
            $sheet->setCellValue([2, $index + 1], "row$code");
            $sheet->setCellValueExplicit([$index + 1, 11], $code, DataType::TYPE_STRING);
            $sheet->setCellValue([$index + 1, 12], "col$code");
        }
        $ascending = ['10', '20', '3', '4'];
        foreach ($ascending as $index => $code) {
            $sheet->setCellValueExplicit([4, $index + 1], $code, DataType::TYPE_STRING);
            $sheet->setCellValue([5, $index + 1], "row$code");
            $sheet->setCellValueExplicit([$index + 1, 14], $code, DataType::TYPE_STRING);
            $sheet->setCellValue([$index + 1, 15], "col$code");
            $sheet->setCellValueExplicit([7, 4 - $index], $code, DataType::TYPE_STRING);
        }

        $sheet->getCell('Z99')->setValue($formula);
        self::assertSame($expectedResult, $sheet->getCell('Z99')->getCalculatedValue());
    }

    public static function providerNumericText(): array
    {
        return [
            'VLOOKUP trailing zero' => ['row1.10', '=VLOOKUP("1.10",A1:B6,2,FALSE)'],
            'VLOOKUP leading zeros' => ['row123', '=VLOOKUP("123",A1:B6,2,FALSE)'],
            'VLOOKUP exponent' => ['row100', '=VLOOKUP("100",A1:B6,2,FALSE)'],
            'VLOOKUP no such text' => ['#N/A', '=VLOOKUP("123.0",A1:B6,2,FALSE)'],
            'VLOOKUP approximate' => ['row20', '=VLOOKUP("25",D1:E4,2,TRUE)'],
            'VLOOKUP approximate, last row' => ['row4', '=VLOOKUP("5",D1:E4,2,TRUE)'],
            'HLOOKUP trailing zero' => ['col1.10', '=HLOOKUP("1.10",A11:F12,2,FALSE)'],
            'HLOOKUP leading zeros' => ['col123', '=HLOOKUP("123",A11:F12,2,FALSE)'],
            'HLOOKUP no such text' => ['#N/A', '=HLOOKUP("123.0",A11:F12,2,FALSE)'],
            'HLOOKUP approximate' => ['col20', '=HLOOKUP("25",A14:D15,2,TRUE)'],
            'LOOKUP' => ['row20', '=LOOKUP("25",{"10";"20";"3";"4"},{"row10";"row20";"row3";"row4"})'],
            'XLOOKUP trailing zero' => ['row1.10', '=XLOOKUP("1.10",A1:A6,B1:B6)'],
            'XLOOKUP no such text' => ['#N/A', '=XLOOKUP("123.0",A1:A6,B1:B6)'],
            'XLOOKUP next larger' => ['row3', '=XLOOKUP("25",D1:D4,E1:E4,"none",1)'],
            'XLOOKUP binary search' => ['row3', '=XLOOKUP("3",D1:D4,E1:E4,"none",0,2)'],
            'MATCH exact' => [2, '=MATCH("1.10",A1:A6,0)'],
            'MATCH ascending' => [2, '=MATCH("25",D1:D4,1)'],
            'MATCH descending' => [2, '=MATCH("25",G1:G4,-1)'],
        ];
    }
}
