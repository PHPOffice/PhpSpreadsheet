<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\NamedRange;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheetTests\Functional\AbstractFunctional;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Named ranges whose value has no leading '=' (which is how the Xlsx reader loads them)
 * must be adjusted like those that have one: absolute parts move, relative parts do not.
 */
class ReferenceHelperNamedRangeTest extends AbstractFunctional
{
    public static function providerInsertRows(): array
    {
        return [
            'unquoted sheet' => ['Data', 'Data!$A$2:$A$4', 'Data!$A$4:$A$6'],
            'quoted sheet' => ['Data', "'Data'!\$A\$2:\$A\$4", "'Data'!\$A\$4:\$A\$6"],
            'sheet name with space' => ['My Data', "'My Data'!\$A\$2:\$A\$4", "'My Data'!\$A\$4:\$A\$6"],
            'relative part is not moved' => ['Data', 'Data!$A$2:$A4', 'Data!$A$4:$A4'],
            'single cell' => ['Data', 'Data!$A$3', 'Data!$A$5'],
            'with leading equals (unchanged behaviour)' => ['Data', '=Data!$A$2:$A$4', '=Data!$A$4:$A$6'],
        ];
    }

    #[DataProvider('providerInsertRows')]
    public function testInsertRows(string $title, string $value, string $expected): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle($title);
        $spreadsheet->addNamedRange(new NamedRange('GLOBAL_NAME', $sheet, $value));
        $spreadsheet->addNamedRange(new NamedRange('LOCAL_NAME', $sheet, $value, true));

        $sheet->insertNewRowBefore(2, 2);

        self::assertSame($expected, $spreadsheet->getDefinedName('GLOBAL_NAME')?->getValue());
        self::assertSame($expected, $spreadsheet->getDefinedName('LOCAL_NAME', $sheet)?->getValue());
        $spreadsheet->disconnectWorksheets();
    }

    public function testDeleteRows(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data');
        $spreadsheet->addNamedRange(new NamedRange('NAME', $sheet, 'Data!$A$4:$A$6'));

        $sheet->removeRow(2, 2);

        self::assertSame('Data!$A$2:$A$4', $spreadsheet->getDefinedName('NAME')?->getValue());
        $spreadsheet->disconnectWorksheets();
    }

    public static function providerDeleteEdge(): array
    {
        return [
            'last row' => ['$A$1:$A$3', 'row', 3, 1, '$A$1:$A$2'],
            'first rows and the row above' => ['$A$2:$A$4', 'row', 1, 2, '$A$1:$A$2'],
            'last rows and the row below' => ['$A$2:$A$4', 'row', 4, 2, '$A$2:$A$3'],
            'last column' => ['$A$1:$C$1', 'column', 'C', 1, '$A$1:$B$1'],
            'first columns and the column before' => ['$B$1:$D$1', 'column', 'A', 2, '$A$1:$B$1'],
            'last row of row range' => ['$1:$3', 'row', 3, 1, '$1:$2'],
            'last column of column range' => ['$A:$C', 'column', 'C', 1, '$A:$B'],
            'first row of reversed range' => ['$A$5:$A$2', 'row', 2, 2, '$A$3:$A$2'],
            'last row of reversed range' => ['$A$5:$A$2', 'row', 5, 1, '$A$4:$A$2'],
            'first column of reversed range' => ['$C$1:$A$1', 'column', 'A', 1, '$B$1:$A$1'],
            'last column of range with reversed rows' => ['$A$5:$C$2', 'column', 'C', 1, '$A$5:$B$2'],
            'range from a name to a cell' => ['OTHER:$A$3', 'row', 3, 1, 'OTHER:$A$3'],
            'range from a name to a cell in column A' => ['OTHER:$A$1', 'column', 'A', 1, 'OTHER:$A$1'],
            'range from an invalid cell to a cell in row 1' => ['ZZZ2020:$A$1', 'row', 1, 1, 'ZZZ2020:$A$1'],
            'reversed range with a sheet name on each end' => ['Data!$A$5:Data!$A$2', 'row', 2, 2, 'Data!$A$3:Data!$A$2'],
            'whole range with a sheet name on each end' => ['Data!$A$2:Data!$A$3', 'row', 2, 2, 'Data!$A$2:Data!$A$3'],
            'relative end is not moved' => ['$A$1:$A3', 'row', 3, 1, '$A$1:$A3'],
            'whole range is left as it was' => ['$A$2:$A$3', 'row', 2, 2, '$A$2:$A$3'],
            'row range when column A is removed' => ['$1:$3', 'column', 'A', 1, '$1:$3'],
            'column range when row 1 is removed' => ['$A:$C', 'row', 1, 1, '$A:$C'],
        ];
    }

    #[DataProvider('providerDeleteEdge')]
    public function testDeleteEdgeOfRange(string $value, string $type, int|string $start, int $count, string $expected): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data');
        $spreadsheet->addNamedRange(new NamedRange('NAME', $sheet, $value));

        if ($type === 'row') {
            $sheet->removeRow((int) $start, $count);
        } else {
            $sheet->removeColumn((string) $start, $count);
        }

        self::assertSame($expected, $spreadsheet->getDefinedName('NAME')?->getValue());
        $spreadsheet->disconnectWorksheets();
    }

    public function testSumAfterDeletingLastRow(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([[10], [20], [30], [1000]]);
        $spreadsheet->addNamedRange(new NamedRange('SALES', $sheet, '$A$1:$A$3'));
        $sheet->setCellValue('C1', '=SUM(SALES)');

        $sheet->removeRow(3);

        self::assertSame(30, $sheet->getCell('C1')->getCalculatedValue());
        $spreadsheet->disconnectWorksheets();
    }

    public function testInsertColumns(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data');
        $spreadsheet->addNamedRange(new NamedRange('NAME', $sheet, 'Data!$B$1:$D$1'));

        $sheet->insertNewColumnBefore('A', 2);

        self::assertSame('Data!$D$1:$F$1', $spreadsheet->getDefinedName('NAME')?->getValue());
        $spreadsheet->disconnectWorksheets();
    }

    public function testOtherSheetIsNotMoved(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data');
        $other = $spreadsheet->createSheet();
        $other->setTitle('Other');
        $spreadsheet->addNamedRange(new NamedRange('NAME', $other, 'Other!$A$2:$A$4'));

        $sheet->insertNewRowBefore(2, 2);

        self::assertSame('Other!$A$2:$A$4', $spreadsheet->getDefinedName('NAME')?->getValue());
        $spreadsheet->disconnectWorksheets();
    }

    public function testInsertRowsAfterXlsxRoundTrip(): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Data');
        $sheet->fromArray([[1], [2], [3], [4], [5]]);
        $spreadsheet->addNamedRange(new NamedRange('VALUES', $sheet, '=Data!$A$2:$A$4'));
        $sheet->setCellValue('C1', '=SUM(VALUES)');

        $reloaded = $this->writeAndReload($spreadsheet, 'Xlsx');
        $spreadsheet->disconnectWorksheets();
        $reloadedSheet = $reloaded->getSheetByNameOrThrow('Data');

        $reloadedSheet->insertNewRowBefore(2, 2);
        Calculation::getInstance($reloaded)->clearCalculationCache();

        self::assertSame("'Data'!\$A\$4:\$A\$6", $reloaded->getDefinedName('VALUES')?->getValue());
        self::assertSame(9, $reloadedSheet->getCell('C1')->getCalculatedValue());
        $reloaded->disconnectWorksheets();
    }
}
