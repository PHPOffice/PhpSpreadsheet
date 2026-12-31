<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\LookupRef;

use PhpOffice\PhpSpreadsheet\Calculation\LookupRef\Formula;

/**
 * Class FormulaTextTest.
 */
class FormulaTextTest extends AllSetupTeardown
{
    #[\PHPUnit\Framework\Attributes\DataProvider('providerFormulaText')]
    public function testFormulaText(string $expectedResult, mixed $value): void
    {
        $sheet = $this->getSheet();
        $reference = 'A1';
        if ($value !== null) {
            $sheet->getCell($reference)->setValue($value);
        }
        $sheet->getCell('D1')->setValue("=FORMULATEXT($reference)");
        $result = $sheet->getCell('D1')->getCalculatedValue();
        self::assertSame($expectedResult, $result);
    }

    public static function providerFormulaText(): array
    {
        return require 'tests/data/Calculation/LookupRef/FORMULATEXT.php';
    }

    public function testNoCell(): void
    {
        self::assertSame('#REF!', Formula::text('B5'));
    }

    public function testSheetNamesWithApostrophesQuotesAndSpaces(): void
    {
        $spreadsheet = $this->getSpreadsheet();
        $apostropheSheet = $this->getSheet()->setTitle("O'Brien");
        $apostropheSheet->setCellValue('A1', 1);
        $apostropheSheet->setCellValue('B1', 2);
        $apostropheSheet->setCellValue('C1', '=A1+B1');
        $apostropheSheet->setCellValue('D1', '=FORMULATEXT(C1)');
        $apostropheSheet->setCellValue('D2', "=FORMULATEXT('O''Brien'!C1)");

        self::assertSame('=A1+B1', $apostropheSheet->getCell('D1')->getCalculatedValue());
        self::assertSame('=A1+B1', $apostropheSheet->getCell('D2')->getCalculatedValue());

        $doubleApostropheSheet = $spreadsheet->createSheet()->setTitle("O''Brien");
        $doubleApostropheSheet->setCellValue('C1', '=A1*B1');

        $quotedSheet = $spreadsheet->createSheet()->setTitle('"North"');
        $quotedSheet->setCellValue('C1', '=A1-B1');

        $spacedSheet = $spreadsheet->createSheet()->setTitle('Sheet 1');
        $spacedSheet->setCellValue('C1', '=A1/B1');

        $results = $spreadsheet->createSheet()->setTitle('Results');
        $results->setCellValue('A1', "=FORMULATEXT('O''Brien'!C1)");
        $results->setCellValue('A2', "=FORMULATEXT('O''''Brien'!C1)");
        $results->setCellValue('A3', "=FORMULATEXT('\"North\"'!C1)");
        $results->setCellValue('A4', "=FORMULATEXT('Sheet 1'!C1)");

        self::assertSame('=A1+B1', $results->getCell('A1')->getCalculatedValue());
        self::assertSame('=A1*B1', $results->getCell('A2')->getCalculatedValue());
        self::assertSame('=A1-B1', $results->getCell('A3')->getCalculatedValue());
        self::assertSame('=A1/B1', $results->getCell('A4')->getCalculatedValue());
    }
}
