<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation;

use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Table;
use PHPUnit\Framework\TestCase;

class StructuredReferenceFormulaTest extends TestCase
{
    #[\PHPUnit\Framework\Attributes\DataProvider('structuredReferenceProvider')]
    public function testStructuredReferences(float $expectedValue, string $cellAddress): void
    {
        $inputFileType = 'Xlsx';
        $inputFileName = __DIR__ . '/../../data/Calculation/TableFormulae.xlsx';

        $reader = IOFactory::createReader($inputFileType);
        $spreadsheet = $reader->load($inputFileName);

        $calculatedCellValue = $spreadsheet->getActiveSheet()->getCell($cellAddress)->getCalculatedValue();
        self::assertEqualsWithDelta($expectedValue, $calculatedCellValue, 1.0e-14, "Failed calculation for cell {$cellAddress}");
    }

    public function testStructuredReferenceHiddenHeaders(): void
    {
        $inputFileType = 'Xlsx';
        $inputFileName = __DIR__ . '/../../data/Calculation/TableFormulae.xlsx';

        $reader = IOFactory::createReader($inputFileType);
        $spreadsheet = $reader->load($inputFileName);
        /** @var Table $table */
        $table = $spreadsheet->getActiveSheet()->getTableByName('DeptSales');

        $cellAddress = 'G8';
        $spreadsheet->getActiveSheet()->getCell($cellAddress)->setValue('=DeptSales[[#Headers][Region]]');
        $result = $spreadsheet->getActiveSheet()->getCell($cellAddress)->getCalculatedValue();
        self::assertSame('Region', $result);

        $spreadsheet->getCalculationEngine()->flushInstance();
        $table->setShowHeaderRow(false);

        $result = $spreadsheet->getActiveSheet()->getCell($cellAddress)->getCalculatedValue();
        self::assertSame(ExcelError::REF(), $result);
    }

    public function testStructuredReferenceInvalidColumn(): void
    {
        $inputFileType = 'Xlsx';
        $inputFileName = __DIR__ . '/../../data/Calculation/TableFormulae.xlsx';

        $reader = IOFactory::createReader($inputFileType);
        $spreadsheet = $reader->load($inputFileName);

        $cellAddress = 'E2';
        $spreadsheet->getActiveSheet()->getCell($cellAddress)->setValue('=[@Sales Amount]*[@[%age Commission]]');

        $result = $spreadsheet->getActiveSheet()->getCell($cellAddress)->getCalculatedValue();
        self::assertSame(ExcelError::REF(), $result);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('specialCharactersProvider')]
    public function testColumnNameWithSpecialCharacters(string $header, string $nameInFormula): void
    {
        $spreadsheet = new Spreadsheet();
        $worksheet = $spreadsheet->getActiveSheet();
        $worksheet->fromArray([
            ['Customer', $header, 'Price', 'Amount'],
            ['A', 10, 1, "=Sales[[#This Row],[{$nameInFormula}]]*Sales[[#This Row],[Price]]"],
            ['B', 20, 2, "=[@[{$nameInFormula}]]*[@Price]"],
        ]);
        $worksheet->addTable(new Table('A1:D3', 'Sales'));
        $worksheet->setCellValue('F1', "=SUM(Sales[{$nameInFormula}])");
        $worksheet->setCellValue('F2', "=SUM(Sales[[{$nameInFormula}]:[Price]])");

        self::assertSame(30, $worksheet->getCell('F1')->getCalculatedValue());
        self::assertSame(33, $worksheet->getCell('F2')->getCalculatedValue());
        self::assertSame(10, $worksheet->getCell('D2')->getCalculatedValue());
        self::assertSame(40, $worksheet->getCell('D3')->getCalculatedValue());

        $spreadsheet->disconnectWorksheets();
    }

    public static function specialCharactersProvider(): array
    {
        return [
            'apostrophe' => ["Prix d'achat", "Prix d''achat"],
            'apostrophe, not escaped' => ["Prix d'achat", "Prix d'achat"],
            'apostrophe at the end' => ["מס'", "מס''"],
            'apostrophe at the end, not escaped' => ["מס'", "מס'"],
            'number sign' => ['#Items', "'#Items"],
            'brackets' => ['Weight [kg]', "Weight '[kg']"],
            'brackets and an apostrophe at the end' => ["[m] d'", "'[m'] d''"],
            'only a closing bracket' => ['0-5]', "0-5']"],
            'at sign' => ['Price @ 20%', "Price '@ 20%"],
            'at sign next to an escaped character' => ["Driver's km @ work", "Driver''s km @ work"],
            'at sign after an escaped bracket' => ['Price [@20%]', "Price '[@20%']"],
        ];
    }

    public static function structuredReferenceProvider(): array
    {
        return [
            [26.0, 'E2'],
            [99.0, 'E3'],
            [141.0, 'E4'],
            [49.2, 'E5'],
            [120.0, 'E6'],
            [135.0, 'E7'],
            [570.2, 'E8'],
            [3970.0, 'C8'],
        ];
    }
}
