<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

/**
 * referenceReturnedByFunction() hands the reference returned by OFFSET() and
 * INDIRECT() on to the function which received it as its first argument. Both
 * helpers give up and return null rather than guess at a reference. These tests
 * cover the cases where they give up.
 *
 * Returning null is not a failure. The caller then behaves as it did before
 * references were passed on, and anchors on the cell holding the formula. So
 * the formula expectations below are the row of that cell, deliberately
 * different from the row the same formula reports when the reference can be
 * derived, which the control tests cover.
 *
 * Most of these guards are reachable from a formula, and are covered that way.
 * offsetReference() and indirectReference() are also called directly, for the
 * guards a formula cannot produce. A reference naming a cell outside the sheet
 * never reaches them from a formula: such a coordinate is rejected while the
 * formula is being evaluated, and OFFSET() returns #REF! for one it is handed.
 */
class ReferenceGuardTest extends TestCase
{
    private ?Spreadsheet $spreadsheet = null;

    protected function tearDown(): void
    {
        Calculation::getInstance()->setSuppressFormulaErrors(false);
        $this->spreadsheet?->disconnectWorksheets();
        $this->spreadsheet = null;
    }

    private function sheet(): Spreadsheet
    {
        if ($this->spreadsheet === null) {
            $this->spreadsheet = new Spreadsheet();
            $this->spreadsheet->getActiveSheet()->fromArray([[1], [2], [3]], null, 'A1');
        }

        return $this->spreadsheet;
    }

    private function offsetReference(): ReflectionMethod
    {
        return new ReflectionMethod(Calculation::class, 'offsetReference');
    }

    private function indirectReference(): ReflectionMethod
    {
        return new ReflectionMethod(Calculation::class, 'indirectReference');
    }

    /**
     * A reference is derived from OFFSET()'s first argument, shifted by its
     * other four. None of them can be text.
     *
     * @param mixed[] $args
     */
    #[DataProvider('providerNonNumericOffsetArguments')]
    public function testOffsetReferenceRejectsNonNumericArguments(array $args): void
    {
        // The arguments are those OFFSET() received, so [0] is its reference.
        self::assertNull($this->offsetReference()->invoke(null, $args, 'A1'));
    }

    /**
     * @return array<string, array{array<int, mixed>}>
     */
    public static function providerNonNumericOffsetArguments(): array
    {
        return [
            'rows text' => [['A1', 'x', 0]],
            'columns text' => [['A1', 0, 'y']],
            'height text' => [['A1', 0, 0, 'h']],
            'width text' => [['A1', 0, 0, 1, 'w']],
        ];
    }

    public function testOffsetReferenceDerivesReferenceFromNumericArguments(): void
    {
        self::assertSame('A2', $this->offsetReference()->invoke(null, ['A1', 1, 0], 'A1'));
    }

    /**
     * Without a reference there is nothing to shift.
     */
    public function testOffsetReferenceNeedsReference(): void
    {
        self::assertNull($this->offsetReference()->invoke(null, ['A1', 0, 0], null));
    }

    /**
     * The pattern which admits a reference is deliberately looser than
     * Coordinate, so a reference naming a cell beyond the last row or column
     * reaches the arithmetic and leaves it through the catch.
     */
    public function testOffsetReferenceRejectsReferenceBeyondSheet(): void
    {
        self::assertNull($this->offsetReference()->invoke(null, ['XFE1', 0, 0], 'XFE1'));
        self::assertNull($this->offsetReference()->invoke(null, ['A1048577', 0, 0], 'A1048577'));
        self::assertNull($this->offsetReference()->invoke(null, ['Data!XFE1', 0, 0], 'Data!XFE1'));
    }

    /**
     * A text address is resolved against the cell being calculated, so without a
     * worksheet to take it from, or a coordinate to resolve a relative address
     * against, there is nothing INDIRECT() can hand on.
     */
    public function testIndirectReferenceNeedsCellContext(): void
    {
        $sheet = $this->sheet()->getActiveSheet();

        self::assertNull($this->indirectReference()->invoke(null, ['A2', null], null, 'A1'));
        self::assertNull($this->indirectReference()->invoke(null, ['A2', null], $sheet, null));
    }

    public function testIndirectReferenceDerivesReferenceWithContext(): void
    {
        $sheet = $this->sheet()->getActiveSheet();

        self::assertSame('Worksheet!A2', $this->indirectReference()->invoke(null, ['A2', null], $sheet, 'B1'));
    }

    /**
     * An argument which is neither text nor an array of text cannot name a
     * reference. INDIRECT() reports #REF! for these anyway, so nothing is lost.
     *
     * @param mixed[] $args
     */
    #[DataProvider('providerNonAddressArguments')]
    public function testIndirectReferenceRejectsNonAddressArguments(array $args): void
    {
        $sheet = $this->sheet()->getActiveSheet();

        self::assertNull($this->indirectReference()->invoke(null, $args, $sheet, 'B1'));
    }

    /**
     * @return array<string, array{array<int, mixed>}>
     */
    public static function providerNonAddressArguments(): array
    {
        return [
            'number' => [[123, null]],
            'boolean' => [[true, null]],
            'float' => [[1.5, null]],
        ];
    }

    /**
     * The same two guards seen from a formula. Each leaves ROW() without a
     * reference, so it reports the row of the cell holding the formula rather
     * than the row the function was pointed at.
     */
    #[DataProvider('providerFormulaWithoutReference')]
    public function testFormulaAnchorsOnOwnRow(string $formula): void
    {
        $sheet = $this->sheet()->getActiveSheet();
        $sheet->getCell('B5')->setValue($formula);

        self::assertSame(5, $sheet->getCell('B5')->getCalculatedValue());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function providerFormulaWithoutReference(): array
    {
        return [
            'OFFSET height text' => ['=ROW(OFFSET(A1,0,0,"h"))'],
            'OFFSET width text' => ['=ROW(OFFSET(A1,0,0,1,"w"))'],
            'INDIRECT number' => ['=ROW(INDIRECT(123))'],
            'INDIRECT boolean' => ['=ROW(INDIRECT(TRUE))'],
        ];
    }

    /**
     * The controls for the test above: given a reference, the same formulas
     * report the row it names.
     */
    public function testFormulaAnchorsOnDerivedReference(): void
    {
        $sheet = $this->sheet()->getActiveSheet();
        $sheet->getCell('B5')->setValue('=ROW(INDIRECT("A2"))');
        self::assertSame(2, $sheet->getCell('B5')->getCalculatedValue());

        $sheet->getCell('B6')->setValue('=ROW(OFFSET(A1,1,0))');
        self::assertSame(2, $sheet->getCell('B6')->getCalculatedValue());
    }

    /**
     * A calculation engine with no spreadsheet has no cell to resolve against.
     * INDIRECT() fails in that situation, and only once formula errors are
     * suppressed does the engine reach the point of asking for the reference it
     * never got, which is where the guard runs.
     */
    public function testIndirectReferenceWithoutCell(): void
    {
        $calculation = Calculation::getInstance();
        self::assertFalse($calculation->getSuppressFormulaErrors());
        $calculation->setSuppressFormulaErrors(true);

        try {
            self::assertSame(1, $calculation->calculateFormula('=ROW(INDIRECT("A2"))'));
        } finally {
            $calculation->setSuppressFormulaErrors(false);
        }
    }
}
