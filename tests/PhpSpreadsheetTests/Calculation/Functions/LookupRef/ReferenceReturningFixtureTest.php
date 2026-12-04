<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\LookupRef;

use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Throwable;

/**
 * Issue 4403: when the engine passes an argument by reference, a function that
 * returns a reference must hand that reference on, not the coordinate of the
 * cell being calculated.
 *
 * Each row of the fixture nests a reference-returning function inside one that
 * takes its first argument by reference (column C), restates the same
 * calculation with a plain reference (column D), and states in column F which of
 * two claims the row makes:
 *
 *  - "C = D = E"  column E holds the answer, which both spellings must produce
 *  - "C = D"      the exact rendering is engine detail, so only agreement is held
 *
 * Only formulas Excel itself accepts can live in the fixture, because a file it
 * would have to repair gets its formulas deleted. A value array passed to a
 * function wanting a reference is rejected by Excel's parser on read, so that
 * case cannot be stored here; ReferenceReturnedByFunctionTest asserts it in PHP.
 *
 * Column E only ever holds a value Excel and PhpSpreadsheet agree on, so a number
 * there is engine-independent. Rows are read from the sheet, which means adding a
 * row to the fixture covers it here.
 */
class ReferenceReturningFixtureTest extends TestCase
{
    private const FILE = 'tests/data/Reader/XLSX/issue.4403.references.xlsx';

    private const SHEET = 'Reference returning';

    private const FIRST_ROW = 3;

    private const CLAIM_VALUE = 'C = D = E';

    private const CLAIM_AGREE = 'C = D';

    private static ?Worksheet $sheet = null;

    public static function tearDownAfterClass(): void
    {
        self::$sheet?->getParentOrThrow()->disconnectWorksheets();
        self::$sheet = null;
    }

    private static function sheet(): Worksheet
    {
        if (self::$sheet === null) {
            $spreadsheet = (new XlsxReader())->load(self::FILE);
            $sheet = $spreadsheet->getSheetByName(self::SHEET);
            if ($sheet === null) {
                throw new RuntimeException('sheet ' . self::SHEET . ' missing from ' . self::FILE);
            }
            self::$sheet = $sheet;
        }

        return self::$sheet;
    }

    /**
     * @return array<string, array{0: int, 1: string, 2: null|string, 3: string}>
     *         row, nested formula, plain-reference formula or null, claim
     */
    public static function rowsProvider(): array
    {
        $sheet = self::sheet();

        $cases = [];
        for ($row = self::FIRST_ROW, $top = $sheet->getHighestRow(); $row <= $top; ++$row) {
            $producer = $sheet->getCell("A$row")->getValue();
            $nested = $sheet->getCell("C$row")->getValue();
            // Skip headers, blank rows and the section note: rows carrying a
            // formula in column C are the cases.
            if (!is_string($producer) || $producer === '') {
                continue;
            }
            if (!is_string($nested) || !str_starts_with($nested, '=')) {
                continue;
            }
            $plain = $sheet->getCell("D$row")->getValue();
            $claim = $sheet->getCell("F$row")->getValue();
            if (!is_string($claim)) {
                throw new RuntimeException("row $row of " . self::SHEET . ' states no claim in column F');
            }
            if (!in_array($claim, [self::CLAIM_VALUE, self::CLAIM_AGREE], true)) {
                throw new RuntimeException("row $row states an unknown claim: $claim");
            }

            $cases["$producer $nested"] = [
                $row,
                $nested,
                (is_string($plain) && str_starts_with($plain, '=')) ? $plain : null,
                $claim,
            ];
        }

        if ($cases === []) {
            throw new RuntimeException('no formula rows found in ' . self::FILE);
        }

        return $cases;
    }

    #[DataProvider('rowsProvider')]
    public function testRowHonoursItsClaim(int $row, string $nested, ?string $plain, string $claim): void
    {
        // SINGLE() is the one function here which cannot merely answer wrongly:
        // handed the coordinate of the cell being calculated, it evaluates that
        // cell, which is itself, and recurses until PHP exhausts memory. That is
        // a fatal error, which cannot be caught and turned into a failed
        // assertion, so those rows skip while the fix is absent.
        if (str_contains($nested, 'SINGLE(') && !ReferenceSupportProbe::resolvesReferencesThroughIndirect()) {
            self::markTestSkipped("row $row: $nested recurses until the engine hands a reference on, so it cannot be asserted yet");
        }

        $sheet = self::sheet();
        $nestedResult = $this->calculate($sheet, "C$row");
        $plainResult = $plain === null ? null : $this->calculate($sheet, "D$row");

        switch ($claim) {
            case self::CLAIM_VALUE:
                $expected = $sheet->getCell("E$row")->getValue();
                self::assertNotNull($expected, "row $row claims an expected value but column E is empty");
                self::assertSame($expected, $nestedResult, "row $row: $nested");
                if ($plain !== null) {
                    self::assertSame($expected, $plainResult, "row $row: $plain");
                }

                break;
            case self::CLAIM_AGREE:
                self::assertNotNull($plain, "row $row claims C = D but column D holds no formula");
                self::assertSame($plainResult, $nestedResult, "row $row: $nested should agree with $plain");

                break;
            default:
                throw new RuntimeException("row $row states an unknown claim: $claim");
        }
    }

    private function calculate(Worksheet $sheet, string $cell): mixed
    {
        try {
            return $sheet->getCell($cell)->getCalculatedValue();
        } catch (Throwable $e) {
            self::fail("$cell threw " . $e->getMessage());
        }
    }
}
