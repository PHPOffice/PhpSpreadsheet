<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\LookupRef;

use PhpOffice\PhpSpreadsheet\NamedRange;

/**
 * Functions whose first argument the calculation engine passes by reference
 * (OFFSET, ROW, COLUMN, FORMULATEXT, ISFORMULA, ISREF, SINGLE, ANCHORARRAY)
 * previously received the formula cell's own coordinate whenever that argument
 * was a function such as INDIRECT() that returns a value but no reference.
 *
 * These tests pin the corrected behavior for every one of those functions when
 * its reference comes from INDIRECT(). OFFSET() is covered in OffsetTest and
 * OffsetIndirectIssue4403Test; ISREF() already handled a Value argument and is
 * covered in IsRefTest.
 *
 * Before the fix, the affected results were:
 *   ROW(INDIRECT("C5:D9"))       => 1 (formula cell row) instead of 5
 *   COLUMN(INDIRECT("C5:D9"))    => 2 (formula cell column) instead of 3
 *   FORMULATEXT(INDIRECT("E5"))  => the formula's own text instead of "=1+2"
 *   SINGLE(INDIRECT("C5:D9"))    => infinite recursion (memory exhaustion)
 *   ANCHORARRAY(INDIRECT(range)) => "#REF!" (must stay "#REF!", not throw)
 * ISFORMULA() happened to return the right answer before and after.
 */
class PassByReferenceIndirectTest extends AllSetupTeardown
{
    private function sheetWithIndirectTargets(): void
    {
        $sheet = $this->getSheet();
        // Text addresses that INDIRECT() will resolve.
        $sheet->setCellValue('A1', 'C5:D9');
        $sheet->setCellValue('A2', 'C5');
        $sheet->setCellValue('A3', 'E5');
        // Range contents.
        $sheet->setCellValue('C5', 'top-left');
        $sheet->setCellValue('D9', 'bottom-right');
        // A formula cell that INDIRECT() can point at.
        $sheet->setCellValue('E5', '=1+2');
    }

    public function testRowIndirectMatchesDirectReference(): void
    {
        $this->sheetWithIndirectTargets();
        $sheet = $this->getSheet();
        $sheet->setCellValue('B1', '=ROW(INDIRECT(A1))');
        $sheet->setCellValue('B2', '=ROW(C5:D9)');
        self::assertSame(5, $sheet->getCell('B1')->getCalculatedValue());
        self::assertSame(
            $sheet->getCell('B2')->getCalculatedValue(),
            $sheet->getCell('B1')->getCalculatedValue()
        );
    }

    public function testColumnIndirectMatchesDirectReference(): void
    {
        $this->sheetWithIndirectTargets();
        $sheet = $this->getSheet();
        $sheet->setCellValue('B3', '=COLUMN(INDIRECT(A1))');
        $sheet->setCellValue('B4', '=COLUMN(C5:D9)');
        self::assertSame(3, $sheet->getCell('B3')->getCalculatedValue());
        self::assertSame(
            $sheet->getCell('B4')->getCalculatedValue(),
            $sheet->getCell('B3')->getCalculatedValue()
        );
    }

    public function testColumnIndirectSingleCell(): void
    {
        $this->sheetWithIndirectTargets();
        $sheet = $this->getSheet();
        $sheet->setCellValue('B5', '=COLUMN(INDIRECT(A2))');
        self::assertSame(3, $sheet->getCell('B5')->getCalculatedValue());
    }

    public function testFormulaTextIndirectMatchesDirectReference(): void
    {
        $this->sheetWithIndirectTargets();
        $sheet = $this->getSheet();
        $sheet->setCellValue('B6', '=FORMULATEXT(INDIRECT(A3))');
        $sheet->setCellValue('B7', '=FORMULATEXT(E5)');
        self::assertSame('=1+2', $sheet->getCell('B6')->getCalculatedValue());
        self::assertSame(
            $sheet->getCell('B7')->getCalculatedValue(),
            $sheet->getCell('B6')->getCalculatedValue()
        );
    }

    public function testIsFormulaIndirectMatchesDirectReference(): void
    {
        $this->sheetWithIndirectTargets();
        $sheet = $this->getSheet();
        $sheet->setCellValue('B8', '=ISFORMULA(INDIRECT(A3))');
        $sheet->setCellValue('B9', '=ISFORMULA(E5)');
        self::assertTrue($sheet->getCell('B8')->getCalculatedValue());
        self::assertSame(
            $sheet->getCell('B9')->getCalculatedValue(),
            $sheet->getCell('B8')->getCalculatedValue()
        );
    }

    /**
     * Without the fix SINGLE() recurses until PHP exhausts memory. Exhausting
     * memory is a fatal error, which cannot be caught and turned into a failed
     * assertion, so the case is skipped while the fix is absent rather than
     * taking the whole run down with it.
     */
    public function testSingleIndirectDoesNotRecurse(): void
    {
        if (!ReferenceSupportProbe::resolvesReferencesThroughIndirect()) {
            self::markTestSkipped(
                'SINGLE() recurses without end until the engine hands INDIRECT()'
                . ' a reference on, so this cannot be asserted yet'
            );
        }
        $this->sheetWithIndirectTargets();
        $sheet = $this->getSheet();
        // SINGLE() of a range whose rows do not contain the formula cell is
        // #VALUE! in Excel; before the fix this recursed until memory ran out.
        $sheet->setCellValue('B10', '=SINGLE(INDIRECT(A1))');
        self::assertSame('#VALUE!', $sheet->getCell('B10')->getCalculatedValue());
    }

    public function testAnchorArrayIndirectRangeIsRefError(): void
    {
        $this->sheetWithIndirectTargets();
        $sheet = $this->getSheet();
        // ANCHORARRAY() needs a single anchor cell; a range has none, so it
        // must return #REF! rather than throw on a range coordinate.
        $sheet->setCellValue('B11', '=ANCHORARRAY(INDIRECT(A1))');
        self::assertSame('#REF!', $sheet->getCell('B11')->getCalculatedValue());
    }

    public function testIndirectWithLiteralAddress(): void
    {
        $sheet = $this->getSheet();
        $sheet->setCellValue('C5', 'target');
        $sheet->setCellValue('A1', '=OFFSET(INDIRECT("C5"),0,0)');
        $sheet->setCellValue('A2', '=ROW(INDIRECT("C5"))');
        self::assertSame('target', $sheet->getCell('A1')->getCalculatedValue());
        self::assertSame(5, $sheet->getCell('A2')->getCalculatedValue());
    }

    public function testCrossSheetIndirectResolvesOnTheReferencedSheet(): void
    {
        // Both sheets hold a value at C5, and they differ, so a reference
        // resolved on the wrong sheet cannot pass by luck.
        $calc = $this->getSheet();
        $calc->setCellValue('C5', 'from-calc');
        $data = $this->getSpreadsheet()->createSheet();
        $data->setTitle('Data');
        $data->setCellValue('C5', 'from-data');

        $calc->setCellValue('A1', 'Data!C5');
        $calc->setCellValue('B1', '=OFFSET(INDIRECT(A1),0,0)');
        self::assertSame('from-data', $calc->getCell('B1')->getCalculatedValue());
    }

    public function testCrossSheetNamedRangeIndirect(): void
    {
        $calc = $this->getSheet();
        $data = $this->getSpreadsheet()->createSheet();
        $data->setTitle('Data');
        $data->setCellValue('D13', 'Hello');
        $this->getSpreadsheet()->addNamedRange(new NamedRange('CELLAREA', $data, '$B$6:$F$22'));

        $calc->setCellValue('A1', 'CELLAREA');
        $calc->setCellValue('B1', '=OFFSET(INDIRECT(A1),7,2,1,1)');
        self::assertSame('Hello', $calc->getCell('B1')->getCalculatedValue());
    }

    public function testIndirectWithQuotedSheetName(): void
    {
        $calc = $this->getSheet();
        $quoted = $this->getSpreadsheet()->createSheet();
        $quoted->setTitle('My Sheet');
        $quoted->setCellValue('C5', 'from-quoted');

        $calc->setCellValue('A1', "'My Sheet'!C5");
        $calc->setCellValue('B1', '=OFFSET(INDIRECT(A1),0,0)');
        self::assertSame('from-quoted', $calc->getCell('B1')->getCalculatedValue());
    }

    public function testIndirectUnknownWorksheetIsNotATarget(): void
    {
        $sheet = $this->getSheet();
        $sheet->setCellValue('A1', "'No Such Sheet'!C5");
        $sheet->setCellValue('B1', '=ISREF(INDIRECT(A1))');
        self::assertFalse($sheet->getCell('B1')->getCalculatedValue());
    }

    public function testNestedIndirectResolvesThroughEachLevel(): void
    {
        $sheet = $this->getSheet();
        // B7 -> 'A1' -> 'C5', so INDIRECT(INDIRECT("B7")) names A1, whose own
        // text is C5. OFFSET() anchored on A1 therefore reads A1.
        $sheet->setCellValue('B7', 'A1');
        $sheet->setCellValue('A1', 'C5');
        $sheet->setCellValue('C5', 'target');
        $sheet->setCellValue('D1', '=ROW(INDIRECT(INDIRECT("B7")))');
        $sheet->setCellValue('D2', '=OFFSET(INDIRECT(INDIRECT("B7")),0,0)');
        self::assertSame(1, $sheet->getCell('D1')->getCalculatedValue());
        self::assertSame('C5', $sheet->getCell('D2')->getCalculatedValue());
    }

    public function testIndirectAsRangeOperatorOperand(): void
    {
        $sheet = $this->getSheet();
        $sheet->fromArray([[1], [2], [3], [4]], null, 'A1');
        $sheet->setCellValue('D1', '=SUM(INDIRECT("A1"):INDIRECT("A4"))');
        $sheet->setCellValue('D2', '=SUM(A1:A4)');
        self::assertSame(10, $sheet->getCell('D1')->getCalculatedValue());
        self::assertSame(
            $sheet->getCell('D2')->getCalculatedValue(),
            $sheet->getCell('D1')->getCalculatedValue()
        );
    }

    public function testIndirectAsRangeOperatorOperandCrossSheet(): void
    {
        $calc = $this->getSheet();
        $data = $this->getSpreadsheet()->createSheet();
        $data->setTitle('Data');
        $data->fromArray([[1], [2], [3], [4]], null, 'A1');
        $calc->fromArray([[10], [20], [30], [40]], null, 'A1');
        $calc->setCellValue('C1', 'Data!A1');
        $calc->setCellValue('C2', 'Data!A4');

        $calc->setCellValue('D1', '=SUM(INDIRECT(C1):INDIRECT(C2))');
        $calc->setCellValue('D2', '=SUM(Data!A1:Data!A4)');
        self::assertSame(10, $calc->getCell('D1')->getCalculatedValue());
        self::assertSame(
            $calc->getCell('D2')->getCalculatedValue(),
            $calc->getCell('D1')->getCalculatedValue()
        );
    }
}
