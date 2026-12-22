<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Shared;

use PhpOffice\PhpSpreadsheet\Shared\StringHelper;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Csv as CsvWriter;
use PhpOffice\PhpSpreadsheetTests\Functional\AbstractFunctional;
use PHPUnit\Framework\Attributes\DataProvider;

class FloatToStringTest extends AbstractFunctional
{
    #[DataProvider('providerFloats')]
    public function testStringConvertsBackToSameFloat(float $float, string $expected): void
    {
        $string = StringHelper::convertToString($float);
        self::assertSame($expected, $string);
        self::assertSame($float, (float) $string);
    }

    public function testWriteAndReload(): void
    {
        $floats = array_column(self::providerFloats(), 0);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        foreach ($floats as $index => $float) {
            $sheet->getCell('A' . ($index + 1))->setValue($float);
        }
        foreach (['Xlsx', 'Xls', 'Ods'] as $format) {
            $reloadedSpreadsheet = $this->writeAndReload($spreadsheet, $format);
            $rsheet = $reloadedSpreadsheet->getActiveSheet();
            foreach ($floats as $index => $float) {
                $value = $rsheet->getCell('A' . ($index + 1))->getValue();
                // some readers return a whole number as an int
                self::assertTrue(is_float($value) || is_int($value), "type for $format");
                self::assertSame($float, (float) $value, "difference for $format");
            }
            $reloadedSpreadsheet->disconnectWorksheets();
        }
        $spreadsheet->disconnectWorksheets();
    }

    public function testCsvKeeps15Digits(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            [0.1 + 0.2, 0.123456789012345, 0.000123456789012345, 1 / 3],
            [1.2345678901234568E+17, 2.220446049250313E-16, 44125.62188657407387, 1.0E+25],
        ], null, 'A1', true);
        $writer = new CsvWriter($spreadsheet);
        $writer->setEnclosureRequired(false);
        ob_start();
        $writer->save('php://output');
        $output = (string) ob_get_clean();
        self::assertSame(
            "0.3,0.123456789012345,0.000123456789012345,0.333333333333333\n"
            . "1.23456789012346E+17,2.22044604925031E-16,44125.6218865741,1.0E+25\n",
            str_replace("\r\n", "\n", $output)
        );
        $spreadsheet->disconnectWorksheets();
    }

    public static function providerFloats(): array
    {
        return [
            'short' => [123.4, '123.4'],
            '15 digits' => [753.149999999999, '753.149999999999'],
            '17 digits' => [44125.62188657407387, '44125.621886574074'],
            'calculation' => [1.1 * 3, '3.3000000000000003'],
            'calculation below 1' => [0.1 + 0.2, '0.30000000000000004'],
            '15 digits below 1' => [0.123456789012345, '0.123456789012345'],
            'leading zeros' => [0.000123456789012345, '0.000123456789012345'],
            'repeating decimal' => [1 / 3, '0.3333333333333333'],
            'negative below 1' => [-0.1 - 0.2, '-0.30000000000000004'],
            'large' => [1.2345678901234568E+17, '1.2345678901234568E+17'],
            'large whole number' => [1234567890123456.0, '1234567890123456'],
            'small' => [2.220446049250313E-16, '2.220446049250313E-16'],
            'short scientific notation' => [1.0E+25, '1.0E+25'],
        ];
    }
}
