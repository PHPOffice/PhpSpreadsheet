<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\LookupRef;

use PhpOffice\PhpSpreadsheet\NamedRange;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * INDEX, CHOOSE, IF, OFFSET and INDIRECT return a reference rather than the
 * value it points at. Functions whose first argument the engine passes by
 * reference (OFFSET, ROW, COLUMN, FORMULATEXT, ISFORMULA, ISREF, SINGLE,
 * ANCHORARRAY) need that reference; without it they anchor on the cell being
 * calculated instead.
 *
 * The two sheets deliberately hold different values, so a reference resolved on
 * the wrong sheet cannot pass by coincidence.
 */
class ReferenceReturnedByFunctionTest extends AllSetupTeardown
{
    private function sheetsWithDistinctValues(): void
    {
        $calc = $this->getSheet();
        $calc->fromArray([[101], [102], [103], [104], [105]], null, 'A1');

        $data = $this->getSpreadsheet()->createSheet();
        $data->setTitle('Data');
        $data->fromArray([[11], [23], [37], [41], [59]], null, 'A1');
        $data->setCellValue('B1', 1);
        $data->setCellValue('B2', 2);
        $data->setCellValue('B3', 3);
        $data->setCellValue('B4', 4);
        $data->setCellValue('B5', 5);
        $data->setCellValue('B6', 'Hello');
        $data->setCellValue('D13', 'Hello');
    }

    /**
     * @return array<string, array{int|string, string}>
     */
    public static function providerReferenceReturning(): array
    {
        return [
            // INDEX derives a reference from its first argument.
            'INDEX cross-sheet' => [37, '=OFFSET(INDEX(Data!A1:A5,2),1,0)'],
            'INDEX same-sheet' => [103, '=OFFSET(INDEX(A1:A5,2),1,0)'],
            'INDEX row and column' => [41, '=OFFSET(INDEX(Data!A1:B5,4,2),0,-1)'],
            'INDEX whole column' => [71, '=SUM(OFFSET(INDEX(Data!A1:A5,2),-1,0,3,1))'],
            // CHOOSE forwards the reference of the argument it selects.
            'CHOOSE first' => [37, '=OFFSET(CHOOSE(1,Data!A2),1,0)'],
            'CHOOSE second' => [41, '=OFFSET(CHOOSE(2,Data!A1,Data!A3),1,0)'],
            // IF forwards the reference of the branch it takes.
            'IF true branch' => [37, '=OFFSET(IF(TRUE,Data!A2,Data!A1),1,0)'],
            'IF false branch' => [11, '=OFFSET(IF(FALSE,Data!A2,Data!A1),0,0)'],
            // OFFSET derives a reference from the one it was given.
            'OFFSET of OFFSET' => [37, '=OFFSET(OFFSET(Data!A1,1,0),1,0)'],
            'OFFSET of OFFSET with size' => ['Hello', '=OFFSET(OFFSET(Data!B6,0,0,1,1),7,2,1,1)'],
            // INDIRECT derives a reference from text.
            'INDIRECT' => [37, '=OFFSET(INDIRECT("Data!A2"),1,0)'],
            // The reference survives through ROW() too.
            'ROW of INDEX' => [2, '=ROW(INDEX(Data!A1:A5,2))'],
            'ROW of CHOOSE' => [2, '=ROW(CHOOSE(1,Data!A2))'],
            'ROW of IF' => [2, '=ROW(IF(TRUE,Data!A2))'],
            'ROW of OFFSET' => [2, '=ROW(OFFSET(Data!A2,0,0))'],
            'ROW of INDIRECT' => [2, '=ROW(INDIRECT("Data!A2"))'],
        ];
    }

    #[DataProvider('providerReferenceReturning')]
    public function testReferenceIsHandedOn(int|string $expected, string $formula): void
    {
        $this->sheetsWithDistinctValues();
        $sheet = $this->getSheet();
        $sheet->setCellValue('H1', $formula);
        self::assertSame($expected, $sheet->getCell('H1')->getCalculatedValue());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function providerValueNotReference(): array
    {
        return [
            // IFS and SWITCH coerce their result to a value in Excel, even when
            // the branch is a range, so OFFSET() must not resolve them.
            'IFS' => ['=OFFSET(IFS(TRUE,Data!A2),1,0)'],
            'SWITCH' => ['=OFFSET(SWITCH(1,1,Data!A2),1,0)'],
            // An array condition makes IF() build a value array.
            'IF with array condition' => ['=OFFSET(IF(Data!A1:A5<>0,Data!A1:A5,0),0,0)'],
            // Dynamic array functions return values.
            'SEQUENCE' => ['=OFFSET(SEQUENCE(2,2),0,0)'],
            'TRANSPOSE' => ['=OFFSET(TRANSPOSE(Data!A1:A2),0,0)'],
            'SORT' => ['=OFFSET(SORT(Data!A1:A5,1),0,0)'],
            'FILTER' => ['=OFFSET(FILTER(Data!A1:A5,Data!A1:A5>0),0,0)'],
            'VSTACK' => ['=OFFSET(VSTACK(Data!A1,Data!A2),0,0)'],
            // An array literal and arithmetic are values too.
            'array literal' => ['=OFFSET({1,2;3,4},0,0)'],
            'arithmetic' => ['=OFFSET(Data!A1:A2*2,0,0)'],
        ];
    }

    #[DataProvider('providerValueNotReference')]
    public function testValueArrayIsNotHandedOnAsReference(string $formula): void
    {
        $this->sheetsWithDistinctValues();
        $sheet = $this->getSheet();
        // Data!A2 holds 23, so had the engine mistaken any of these for a
        // reference the formula would land on a cell instead of returning 0.
        $sheet->setCellValue('H1', $formula);
        self::assertSame(0, $sheet->getCell('H1')->getCalculatedValue());
    }

    public function testNamedRangeStillWorksAsReference(): void
    {
        $this->sheetsWithDistinctValues();
        $calc = $this->getSheet();
        $data = $this->getSpreadsheet()->getSheetByName('Data');
        self::assertNotNull($data);
        $this->getSpreadsheet()->addNamedRange(new NamedRange('CELLAREA', $data, '$B$6:$F$22'));

        $calc->setCellValue('H1', '=OFFSET(CELLAREA,7,2,1,1)');
        self::assertSame('Hello', $calc->getCell('H1')->getCalculatedValue());
    }

    public function testIndirectOfNamedRangeOnOtherSheet(): void
    {
        $this->sheetsWithDistinctValues();
        $calc = $this->getSheet();
        $data = $this->getSpreadsheet()->getSheetByName('Data');
        self::assertNotNull($data);
        $this->getSpreadsheet()->addNamedRange(new NamedRange('CELLAREA', $data, '$B$6:$F$22'));

        $calc->setCellValue('A1', 'CELLAREA');
        $calc->setCellValue('H1', '=OFFSET(INDIRECT(A1),7,2,1,1)');
        self::assertSame('Hello', $calc->getCell('H1')->getCalculatedValue());
    }

    public function testChainedReferenceReturningFunctions(): void
    {
        $this->sheetsWithDistinctValues();
        $sheet = $this->getSheet();
        // INDEX() names Data!A2, the inner OFFSET() moves to Data!A3, and the
        // outer OFFSET() reads it. Each link has to hand its reference on.
        $sheet->setCellValue('H1', '=OFFSET(OFFSET(INDEX(Data!A1:A5,2),1,0),0,0)');
        self::assertSame(37, $sheet->getCell('H1')->getCalculatedValue());
    }
}
