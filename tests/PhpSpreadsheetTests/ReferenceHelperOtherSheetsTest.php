<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Collection\Memory\SimpleCache3;
use PhpOffice\PhpSpreadsheet\Exception as SpreadsheetException;
use PhpOffice\PhpSpreadsheet\Settings;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Inserting or deleting rows or columns on one worksheet must also adjust
 * the formulas on other worksheets which refer to it.
 */
class ReferenceHelperOtherSheetsTest extends TestCase
{
    private ?Spreadsheet $spreadsheet = null;

    protected function tearDown(): void
    {
        if ($this->spreadsheet !== null) {
            $this->spreadsheet->disconnectWorksheets();
            $this->spreadsheet = null;
        }
    }

    public function testIssue3380(): void
    {
        $this->spreadsheet = new Spreadsheet();
        $sheet1 = $this->spreadsheet->getActiveSheet()->setTitle('Sheet1');
        $sheet2 = $this->spreadsheet->createSheet()->setTitle('Sheet2');
        $sheet2->fromArray([[1], [2], [3]]);
        $sheet1->getCell('A1')->setValue('=SUM(Sheet2!A1:A3)');
        self::assertSame(6, $sheet1->getCell('A1')->getCalculatedValue());

        $sheet2->removeRow(2);

        self::assertSame('=SUM(Sheet2!A1:A2)', $sheet1->getCell('A1')->getValue());
        Calculation::getInstance($this->spreadsheet)->clearCalculationCache();
        self::assertSame(4, $sheet1->getCell('A1')->getCalculatedValue());
    }

    /**
     * The same formula, with every reference qualified by the sheet name, is put on the edited sheet
     * (in a cell which does not move) and on another sheet. Both must end up the same.
     */
    #[DataProvider('providerSameAsOnEditedSheet')]
    public function testSameAsOnEditedSheet(string $operation, string $formula): void
    {
        $this->spreadsheet = new Spreadsheet();
        $data = $this->spreadsheet->getActiveSheet()->setTitle('Data');
        $report = $this->spreadsheet->createSheet()->setTitle('Report');
        $data->fromArray(self::numbers(), null, 'C3');
        $data->getCell('A1')->setValue($formula);
        $report->getCell('A1')->setValue($formula);
        self::assertSame($data->getCell('A1')->getCalculatedValue(), $report->getCell('A1')->getCalculatedValue());

        self::edit($data, $operation);

        $expected = $data->getCell('A1')->getValue();
        self::assertNotSame($formula, $expected, 'formula on edited sheet should have changed');
        self::assertSame($expected, $report->getCell('A1')->getValue());
        Calculation::getInstance($this->spreadsheet)->clearCalculationCache();
        self::assertSame($data->getCell('A1')->getCalculatedValue(), $report->getCell('A1')->getCalculatedValue());
    }

    public static function providerSameAsOnEditedSheet(): array
    {
        $formulas = [
            'cell' => '=Data!D6',
            'absolute cell' => '=Data!$D$6',
            'mixed absolute cells' => '=Data!$D6+Data!D$6',
            'range' => '=SUM(Data!C3:E8)',
            'absolute range' => '=SUM(Data!$C$3:$E$8)',
            'quoted sheet name' => "=SUM('Data'!C3:E8)",
            'sheet name in other case' => '=SUM(DATA!C3:E8)',
            'two references' => '=Data!C3*Data!E8',
            'text which looks like a reference' => '=IF(Data!D6>0,"Data!D6",Data!D7)',
        ];
        $operations = [
            'insert row' => ['row range' => '=SUM(Data!3:8)'],
            'insert rows' => ['row range' => '=SUM(Data!3:8)'],
            'remove row' => ['row range' => '=SUM(Data!3:8)'],
            'remove rows' => ['row range' => '=SUM(Data!3:8)'],
            'insert column' => ['column range' => '=SUM(Data!C:E)'],
            'insert columns' => ['column range' => '=SUM(Data!C:E)'],
            'remove column' => ['column range' => '=SUM(Data!C:E)'],
        ];
        $cases = [];
        foreach ($operations as $operation => $extraFormulas) {
            foreach ($formulas + $extraFormulas as $name => $formula) {
                $cases["$operation, $name"] = [$operation, $formula];
            }
        }

        return $cases;
    }

    public function testOnlyReferencesToEditedSheetAreMoved(): void
    {
        $this->spreadsheet = new Spreadsheet();
        $data = $this->spreadsheet->getActiveSheet()->setTitle('Data');
        $this->spreadsheet->createSheet()->setTitle('Other');
        $report = $this->spreadsheet->createSheet()->setTitle('Report');
        $report->getCell('A1')->setValue('=A3+Data!A3+Other!A3+SUM(B3:B5)+SUM(Data!B3:B5)+SUM(Other!B3:B5)');

        $data->insertNewRowBefore(2);

        self::assertSame(
            '=A3+Data!A4+Other!A3+SUM(B3:B5)+SUM(Data!B4:B6)+SUM(Other!B3:B5)',
            $report->getCell('A1')->getValue()
        );
    }

    public function testSheetsWithSimilarNames(): void
    {
        $this->spreadsheet = new Spreadsheet();
        $data = $this->spreadsheet->getActiveSheet()->setTitle('Data');
        $data2 = $this->spreadsheet->createSheet()->setTitle('Data2');
        $this->spreadsheet->createSheet()->setTitle('Data22');
        $report = $this->spreadsheet->createSheet()->setTitle('Report');
        $report->getCell('A1')->setValue('=Data!A3+Data2!A3+Data22!A3');

        $data->insertNewRowBefore(2);
        self::assertSame('=Data!A4+Data2!A3+Data22!A3', $report->getCell('A1')->getValue());

        $data2->insertNewRowBefore(2, 2);
        self::assertSame('=Data!A4+Data2!A5+Data22!A3', $report->getCell('A1')->getValue());
    }

    #[DataProvider('providerSheetNames')]
    public function testSheetNames(string $title, string $formula, string $expected): void
    {
        $this->spreadsheet = new Spreadsheet();
        $data = $this->spreadsheet->getActiveSheet()->setTitle($title);
        $report = $this->spreadsheet->createSheet()->setTitle('Report');
        $data->getCell('A3')->setValue(30);
        $report->getCell('A1')->setValue($formula);
        self::assertSame(30, $report->getCell('A1')->getCalculatedValue());

        $data->insertNewRowBefore(2);

        self::assertSame($expected, $report->getCell('A1')->getValue());
        Calculation::getInstance($this->spreadsheet)->clearCalculationCache();
        self::assertSame(30, $report->getCell('A1')->getCalculatedValue());
    }

    public static function providerSheetNames(): array
    {
        return [
            'name with space' => ['My Data', "='My Data'!A3", "='My Data'!A4"],
            'name which is a number' => ['2026', "='2026'!A3", "='2026'!A4"],
            'quoted non-ASCII name' => ['数据', "='数据'!A3", "='数据'!A4"],
            'unquoted non-ASCII name' => ['数据', '=数据!A3', '=数据!A4'],
            'name with an apostrophe' => ["O'Brien", "='O''Brien'!A3", "='O''Brien'!A4"],
            'name in another case' => ['Data', '=DATA!A3', '=Data!A4'],
            'non-ASCII name in another case' => ['Résumé', '=RÉSUMÉ!A3', '=Résumé!A4'],
        ];
    }

    public function testTextAndOwnReferencesAreLeftAlone(): void
    {
        $this->spreadsheet = new Spreadsheet();
        $data = $this->spreadsheet->getActiveSheet()->setTitle('Data');
        $report = $this->spreadsheet->createSheet()->setTitle('Report');
        $report->getCell('A1')->setValueExplicit('Data!A3', DataType::TYPE_STRING);
        $report->getCell('A2')->setValue('="Data!A3"');
        $report->getCell('A3')->setValue('=A5+SUM(B3:B5)');
        $report->getCell('A4')->setValue(4);

        $data->insertNewRowBefore(2);
        $data->insertNewColumnBefore('A');

        self::assertSame('Data!A3', $report->getCell('A1')->getValue());
        self::assertSame('="Data!A3"', $report->getCell('A2')->getValue());
        self::assertSame('=A5+SUM(B3:B5)', $report->getCell('A3')->getValue());
        self::assertSame(4, $report->getCell('A4')->getValue());
    }

    /**
     * A formula which is too long to be adjusted is refused, as it is on the edited sheet itself,
     * but only if it mentions the edited sheet.
     */
    public function testFormulaTooLongToAdjust(): void
    {
        $this->spreadsheet = new Spreadsheet();
        $data = $this->spreadsheet->getActiveSheet()->setTitle('Data');
        $report = $this->spreadsheet->createSheet()->setTitle('Report');
        $this->spreadsheet->createSheet()->setTitle('Other');
        $tooLong = str_repeat('+1', intdiv(Calculation::MAX_FORMULA_LENGTH, 2));
        $report->getCell('A1')->setValueExplicit('=Other!A3' . $tooLong, DataType::TYPE_FORMULA);

        $data->insertNewRowBefore(2);
        self::assertSame('=Other!A3' . $tooLong, $report->getCell('A1')->getValue());

        $report->getCell('A2')->setValueExplicit('=Data!A3' . $tooLong, DataType::TYPE_FORMULA);
        $this->expectException(SpreadsheetException::class);
        $this->expectExceptionMessage('Formula exceeds the maximum supported length');
        $data->insertNewRowBefore(2);
    }

    public function testCellObjectOfOtherSheetIsStillUsable(): void
    {
        $this->spreadsheet = new Spreadsheet();
        $data = $this->spreadsheet->getActiveSheet()->setTitle('Data');
        $report = $this->spreadsheet->createSheet()->setTitle('Report');
        $report->fromArray([['a', 'b'], ['c', '=Data!A3']]);
        $cell = $report->getCell('A1');

        $data->insertNewRowBefore(2);

        self::assertSame('A1', $cell->getCoordinate());
        $cell->setValue('changed');
        self::assertSame([['changed', 'b'], ['c', '=Data!A4']], $report->toArray(null, false, false));
    }

    public function testNewCellObjectOfOtherSheetIsStillUsable(): void
    {
        $this->spreadsheet = new Spreadsheet();
        $data = $this->spreadsheet->getActiveSheet()->setTitle('Data');
        $report = $this->spreadsheet->createSheet()->setTitle('Report');
        $report->fromArray([['a', 'b'], ['c', '=Data!A3']]);
        $cell = $report->getCell('B1');
        $cell->setValue('changed');

        $data->insertNewRowBefore(2);

        self::assertSame('B1', $cell->getCoordinate());
        $cell->setValue('changed again');
        self::assertSame([['a', 'changed again'], ['c', '=Data!A4']], $report->toArray(null, false, false));
    }

    public function testOtherSheetCanBeIteratedWhileRowsAreInserted(): void
    {
        $this->spreadsheet = new Spreadsheet();
        $data = $this->spreadsheet->getActiveSheet()->setTitle('Data');
        $report = $this->spreadsheet->createSheet()->setTitle('Report');
        $report->fromArray([['a', 'b'], ['c', '=Data!A3']]);
        $seen = [];
        foreach ($report->getRowIterator() as $row) {
            foreach ($row->getCellIterator() as $cell) {
                $data->insertNewRowBefore(2);
                $seen[] = $cell->getCoordinate();
            }
        }

        self::assertSame(['A1', 'B1', 'A2', 'B2'], $seen);
        self::assertSame('=Data!A7', $report->getCell('B2')->getValue());
    }

    public function testFormulaCellsRemainTrackedAcrossValueChangesAndDeletion(): void
    {
        $this->spreadsheet = new Spreadsheet();
        $data = $this->spreadsheet->getActiveSheet()->setTitle('Data');
        $report = $this->spreadsheet->createSheet()->setTitle('Report');
        $report->getCell('A1')->setValue('=Data!A3');
        $report->getCell('B1')->setValue('=Data!A3');
        $report->getCell('A1')->setValueExplicit('=Data!A3', DataType::TYPE_STRING);

        $data->insertNewRowBefore(2);

        self::assertSame('=Data!A3', $report->getCell('A1')->getValue());
        self::assertSame('=Data!A4', $report->getCell('B1')->getValue());

        $report->getCell('A1')->setValue('=Data!A3');
        $report->getCell('B1')->setValue(5);
        $data->insertNewRowBefore(2);

        self::assertSame('=Data!A4', $report->getCell('A1')->getValue());
        self::assertSame(5, $report->getCell('B1')->getValue());

        $report->getCellCollection()->delete('A1');
        $report->getCell('C1')->setValue('=Data!A3');
        $data->insertNewRowBefore(2);

        self::assertFalse($report->cellExists('A1'));
        self::assertSame('=Data!A4', $report->getCell('C1')->getValue());
    }

    public function testFormulaCellsRemainTrackedAfterMoveCloneAndSerialization(): void
    {
        $previousCache = Settings::getCache();
        Settings::setCache(new SimpleCache3());
        $serialized = null;

        try {
            $this->spreadsheet = new Spreadsheet();
            $data = $this->spreadsheet->getActiveSheet()->setTitle('Data');
            $report = $this->spreadsheet->createSheet()->setTitle('Report');
            $report->getCell('B2')->setValue('=Data!A3');
            $report->insertNewRowBefore(2);
            self::assertSame('=Data!A3', $report->getCell('B3')->getValue());

            $copy = clone $report;
            $copy->setTitle('Copy');
            $this->spreadsheet->addSheet($copy);
            $serialized = unserialize(serialize($this->spreadsheet));
            self::assertInstanceOf(Spreadsheet::class, $serialized);

            $data->insertNewRowBefore(2);
            self::assertSame('=Data!A4', $report->getCell('B3')->getValue());
            self::assertSame('=Data!A4', $copy->getCell('B3')->getValue());

            $serializedData = $serialized->getSheetByName('Data');
            self::assertNotNull($serializedData);
            $serializedData->insertNewRowBefore(2);
            self::assertSame('=Data!A4', $serialized->getSheetByName('Report')?->getCell('B3')->getValue());
            self::assertSame('=Data!A4', $serialized->getSheetByName('Copy')?->getCell('B3')->getValue());
        } finally {
            if ($serialized instanceof Spreadsheet) {
                $serialized->disconnectWorksheets();
            }
            $this->spreadsheet?->disconnectWorksheets();
            $this->spreadsheet = null;
            Settings::setCache($previousCache);
        }
    }

    public function testFormulaCellsRemainTrackedAfterSheetRename(): void
    {
        $this->spreadsheet = new Spreadsheet();
        $data = $this->spreadsheet->getActiveSheet()->setTitle('Data');
        $report = $this->spreadsheet->createSheet()->setTitle('Report');
        $report->getCell('A1')->setValue('=Data!A3');

        $data->setTitle('Source');
        self::assertSame('=Source!A3', $report->getCell('A1')->getValue());

        $data->insertNewRowBefore(2);
        self::assertSame('=Source!A4', $report->getCell('A1')->getValue());
    }

    public function testFormulaTrackingWithSerializedCellCache(): void
    {
        $previousCache = Settings::getCache();
        Settings::setCache(new SerializedCellCache());

        try {
            $this->spreadsheet = new Spreadsheet();
            $data = $this->spreadsheet->getActiveSheet()->setTitle('Data');
            $report = $this->spreadsheet->createSheet()->setTitle('Report');
            $report->getCell('A1')->setValue('=Data!A3');
            $report->getCell('B1')->setValue(5);

            $data->insertNewRowBefore(2);
            self::assertSame('=Data!A4', $report->getCell('A1')->getValue());
            self::assertSame(5, $report->getCell('B1')->getValue());

            $report->getCell('A1')->setValue(7);
            $report->getCell('C1')->setValue('=Data!A3');
            $data->insertNewRowBefore(2);
            self::assertSame(7, $report->getCell('A1')->getValue());
            self::assertSame('=Data!A4', $report->getCell('C1')->getValue());
        } finally {
            $this->spreadsheet?->disconnectWorksheets();
            $this->spreadsheet = null;
            Settings::setCache($previousCache);
        }
    }

    /** @return int[][] */
    private static function numbers(): array
    {
        $numbers = [];
        for ($row = 0; $row < 6; ++$row) {
            $numbers[] = [$row * 3 + 1, $row * 3 + 2, $row * 3 + 3];
        }

        return $numbers;
    }

    private static function edit(Worksheet $sheet, string $operation): void
    {
        match ($operation) {
            'insert row' => $sheet->insertNewRowBefore(5),
            'insert rows' => $sheet->insertNewRowBefore(5, 3),
            'remove row' => $sheet->removeRow(5),
            'remove rows' => $sheet->removeRow(4, 2),
            'insert column' => $sheet->insertNewColumnBefore('D'),
            'insert columns' => $sheet->insertNewColumnBefore('D', 2),
            'remove column' => $sheet->removeColumn('C'),
            default => self::fail("unknown operation $operation"),
        };
    }
}
