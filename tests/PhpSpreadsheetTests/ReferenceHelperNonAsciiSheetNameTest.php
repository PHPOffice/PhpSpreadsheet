<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\NamedRange;
use PhpOffice\PhpSpreadsheet\ReferenceHelper;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A reference which names its worksheet without quotes must be recognised
 * when the name of the worksheet has letters which are not ASCII.
 */
class ReferenceHelperNonAsciiSheetNameTest extends TestCase
{
    private ?Spreadsheet $spreadsheet = null;

    protected function tearDown(): void
    {
        if ($this->spreadsheet !== null) {
            $this->spreadsheet->disconnectWorksheets();
            $this->spreadsheet = null;
        }
    }

    #[DataProvider('providerOwnSheetInsertRow')]
    public function testReferenceToOwnSheetIsAdjustedWhenRowIsInserted(string $title, string $formula, string $expected): void
    {
        $this->spreadsheet = new Spreadsheet();
        $sheet = $this->spreadsheet->getActiveSheet()->setTitle($title);
        $sheet->fromArray([[1, 2], [3, 4], [5, 6]], null, 'A3');
        $sheet->getCell('D1')->setValue($formula);
        $before = $sheet->getCell('D1')->getCalculatedValue();
        self::assertIsNumeric($before);

        $sheet->insertNewRowBefore(2);

        self::assertSame($expected, $sheet->getCell('D1')->getValue());
        Calculation::getInstance($this->spreadsheet)->clearCalculationCache();
        self::assertSame($before, $sheet->getCell('D1')->getCalculatedValue());
    }

    /** @return array<string, array{string, string, string}> */
    public static function providerOwnSheetInsertRow(): array
    {
        return [
            'Chinese name' => ['数据', '=数据!A3', '=数据!A4'],
            'Chinese name, absolute reference' => ['数据', '=数据!$B$3', '=数据!$B$4'],
            'Chinese name, cell range' => ['数据', '=SUM(数据!A3:B5)', '=SUM(数据!A4:B6)'],
            'Chinese name, row range' => ['数据', '=SUM(数据!3:5)', '=SUM(数据!4:6)'],
            'Chinese name, two references' => ['数据', '=数据!A3+数据!B5', '=数据!A4+数据!B6'],
            'Chinese name with digits' => ['数据2024', '=数据2024!A3', '=数据2024!A4'],
            'accented name' => ['Données', '=Données!A3', '=Données!A4'],
            'Cyrillic name' => ['Данные', '=SUM(Данные!A3:B5)', '=SUM(Данные!A4:B6)'],
            'Thai name' => ['ข้อมูล', '=SUM(ข้อมูล!A3:B5)', '=SUM(ข้อมูล!A4:B6)'],
            'name which ends with a combining mark' => ['हिंदी', '=हिंदी!A3', '=हिंदी!A4'],
            // As for ASCII names, the name is written as the title of the worksheet has it.
            'other case, cell' => ['Données', '=DONNÉES!A3', '=Données!A4'],
            'other case, cell range' => ['Données', '=SUM(DONNÉES!A3:B5)', '=SUM(Données!A4:B6)'],
            'other case, row range' => ['Données', '=SUM(DONNÉES!3:5)', '=SUM(Données!4:6)'],
            'other case, quoted' => ['Données', "='DONNÉES'!A3", "='Données'!A4"],
            'other case, quoted Cyrillic' => ['Данные', "='ДАННЫЕ'!A3", "='Данные'!A4"],
            'both cases, quoted' => ['Données', "='Données'!A3+'DONNÉES'!B5", "='Données'!A4+'Données'!B6"],
        ];
    }

    #[DataProvider('providerOwnSheetInsertColumn')]
    public function testColumnRangeOfOwnSheetIsAdjustedWhenColumnIsInserted(string $title, string $formula, string $expected): void
    {
        $this->spreadsheet = new Spreadsheet();
        $sheet = $this->spreadsheet->getActiveSheet()->setTitle($title);
        $sheet->getCell('A5')->setValue($formula);

        $sheet->insertNewColumnBefore('B');

        self::assertSame($expected, $sheet->getCell('A5')->getValue());
    }

    /** @return array<string, array{string, string, string}> */
    public static function providerOwnSheetInsertColumn(): array
    {
        return [
            'Chinese name' => ['数据', '=SUM(数据!C:D)', '=SUM(数据!D:E)'],
            'name which ends with a combining mark' => ['हिंदी', '=SUM(हिंदी!C:D)', '=SUM(हिंदी!D:E)'],
            'other case' => ['Données', '=SUM(DONNÉES!C:D)', '=SUM(Données!D:E)'],
        ];
    }

    public function testNamedRangeOfOwnSheetIsAdjusted(): void
    {
        $this->spreadsheet = new Spreadsheet();
        $sheet = $this->spreadsheet->getActiveSheet()->setTitle('数据');
        $sheet->fromArray([[1, 2], [3, 4], [5, 6]], null, 'A3');
        $this->spreadsheet->addNamedRange(new NamedRange('block', $sheet, '数据!$A$3:$B$5'));
        $sheet->getCell('D1')->setValue('=SUM(block)');

        $sheet->insertNewRowBefore(2);

        self::assertSame('数据!$A$4:$B$6', $this->spreadsheet->getNamedRange('block')?->getValue());
        self::assertSame(21, $sheet->getCell('D1')->getCalculatedValue());
    }

    /**
     * A reference is replaced by caseless matching of its text, so that is also what decides
     * whether a name is the name of this worksheet. STRASSE is not replaced, and A3 must still be.
     */
    #[DataProvider('providerNameWhichDiffersByMoreThanCase')]
    public function testNameWhichDiffersByMoreThanCaseIsLeftAlone(string $title, string $formula, string $expected): void
    {
        $this->spreadsheet = new Spreadsheet();
        $sheet = $this->spreadsheet->getActiveSheet()->setTitle($title);
        $sheet->getCell('D1')->setValue($formula);

        $sheet->insertNewRowBefore(2);

        self::assertSame($expected, $sheet->getCell('D1')->getValue());
    }

    /** @return array<string, array{string, string, string}> */
    public static function providerNameWhichDiffersByMoreThanCase(): array
    {
        return [
            'sharp s' => ['Straße', '=A3+STRASSE!A3', '=A4+STRASSE!A3'],
            'dotless i' => ['Kırmızı', '=A3+KIRMIZI!A3', '=A4+KIRMIZI!A3'],
        ];
    }

    #[DataProvider('providerOtherSheetInsertRow')]
    public function testReferenceToOtherSheetIsLeftAloneWhenRowIsInserted(string $title, string $otherTitle, string $formula, string $expected): void
    {
        $this->spreadsheet = new Spreadsheet();
        $sheet = $this->spreadsheet->getActiveSheet()->setTitle($title);
        $this->spreadsheet->createSheet()->setTitle($otherTitle);
        $sheet->getCell('D1')->setValue($formula);

        $sheet->insertNewRowBefore(2);

        self::assertSame($expected, $sheet->getCell('D1')->getValue());
    }

    /** @return array<string, array{string, string, string, string}> */
    public static function providerOtherSheetInsertRow(): array
    {
        return [
            // Only the ASCII end of the name of the other worksheet was seen, and that is the name of this worksheet.
            'other name ends with own name, cell range' => ['Q1', 'ÉtéQ1', '=SUM(ÉtéQ1!A3:A5)', '=SUM(ÉtéQ1!A3:A5)'],
            'other name ends with own name, cell' => ['Q1', '销售Q1', '=销售Q1!A3+Q1!A3', '=销售Q1!A3+Q1!A4'],
            'other name has a combining mark before own name' => ['Q1', 'हिंदीQ1', '=हिंदीQ1!A3+Q1!A3', '=हिंदीQ1!A3+Q1!A4'],
            'own name is not ASCII, other name is ASCII' => ['数据', 'Report', '=Report!A3+数据!B5+C7', '=Report!A3+数据!B6+C8'],
            'both names are not ASCII' => ['数据', '报表', '=报表!A3+数据!B5', '=报表!A3+数据!B6'],
            'own name is ASCII, other name is not ASCII' => ['Report', '数据', '=数据!A3+A3', '=数据!A3+A4'],
        ];
    }

    #[DataProvider('providerOtherSheetInsertColumn')]
    public function testReferenceToOtherSheetIsLeftAloneWhenColumnIsInserted(string $title, string $otherTitle, string $formula, string $expected): void
    {
        $this->spreadsheet = new Spreadsheet();
        $sheet = $this->spreadsheet->getActiveSheet()->setTitle($title);
        $this->spreadsheet->createSheet()->setTitle($otherTitle);
        $sheet->getCell('A5')->setValue($formula);

        $sheet->insertNewColumnBefore('B');

        self::assertSame($expected, $sheet->getCell('A5')->getValue());
    }

    /** @return array<string, array{string, string, string, string}> */
    public static function providerOtherSheetInsertColumn(): array
    {
        return [
            'other name ends with own name, column range' => ['Q1', '销售Q1', '=SUM(销售Q1!C:D)+SUM(Q1!C:D)', '=SUM(销售Q1!C:D)+SUM(Q1!D:E)'],
            // The ASCII start of the name was taken for a cell, so the name itself was changed.
            'other name starts like a cell address' => ['Report', 'Q1数据', '=Q1数据!A3', '=Q1数据!A3'],
        ];
    }

    /**
     * Formulas are copied without a worksheet name, and so are shared formulas when a file is read.
     * Nothing changes for those: whether they should adjust references to other worksheets is issue 5091.
     */
    public function testCopiedFormulaIsAdjustedAsBefore(): void
    {
        $this->spreadsheet = new Spreadsheet();
        $this->spreadsheet->getActiveSheet()->setTitle('数据');
        $sheet = $this->spreadsheet->createSheet()->setTitle('Sum');
        $sheet->getCell('C1')->setValue('=数据!A1*2');

        $sheet->copyCells('C1', 'C1:C3', false);

        self::assertSame('=数据!A2*2', $sheet->getCell('C2')->getValue());
        self::assertSame('=数据!A3*2', $sheet->getCell('C3')->getValue());
    }

    /**
     * The end of a name was taken for a cell when the letter before it is not ASCII, so the name itself was changed.
     */
    #[DataProvider('providerNameWhichEndsLikeCellAddress')]
    public function testNameWhichEndsLikeCellAddressIsLeftAlone(string $formula, string $expectedAfterRow, string $expectedAfterColumn): void
    {
        $this->spreadsheet = new Spreadsheet();
        $sheet = $this->spreadsheet->getActiveSheet();
        $sheet->getCell('D5')->setValue($formula);

        $sheet->insertNewRowBefore(1);
        self::assertSame($expectedAfterRow, $sheet->getCell('D6')->getValue());

        $sheet->insertNewColumnBefore('A');
        self::assertSame($expectedAfterColumn, $sheet->getCell('E6')->getValue());
    }

    /** @return array<string, array{string, string, string}> */
    public static function providerNameWhichEndsLikeCellAddress(): array
    {
        return [
            'ASCII name, as before' => ['=rateA3*A3', '=rateA3*A4', '=rateA3*B4'],
            'Chinese name' => ['=税率A3*A3', '=税率A3*A4', '=税率A3*B4'],
            'Chinese name only' => ['=销售额Q1*2', '=销售额Q1*2', '=销售额Q1*2'],
        ];
    }

    public function testFormulaIsKeptWhenWorksheetNameIsNotUtf8(): void
    {
        $formula = ReferenceHelper::getInstance()
            ->updateFormulaReferences("=A3+'?data'!A3", 'A2', 0, 1, "\xFFdata", true);

        self::assertSame("=A4+'?data'!A3", $formula);
    }

    public function testFormulaWhichIsNotUtf8IsAdjustedAsBefore(): void
    {
        $formula = ReferenceHelper::getInstance()
            ->updateFormulaReferences("=A3+'\xFFdata'!A3", 'A2', 0, 1, 'Data', true);

        self::assertSame("=A4+'\xFFdata'!A3", $formula);
    }
}
