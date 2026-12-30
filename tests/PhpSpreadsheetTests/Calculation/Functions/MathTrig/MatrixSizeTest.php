<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Calculation\Functions\MathTrig;

use PhpOffice\PhpSpreadsheet\Calculation\MathTrig\MatrixFunctions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * MDETERM and MINVERSE must not need a time which grows with the factorial of the size.
 */
class MatrixSizeTest extends TestCase
{
    /**
     * A matrix of integers with determinant 1.
     *
     * @return int[][]
     */
    private static function unitLowerTimesUpper(int $size): array
    {
        $matrix = [];
        for ($row = 0; $row < $size; ++$row) {
            for ($column = 0; $column < $size; ++$column) {
                // L has 1 on and below the diagonal, U has 1 on and above the diagonal,
                // so L * U has min(row, column) + 1 in each cell, and determinant 1.
                $matrix[$row][$column] = min($row, $column) + 1;
            }
        }

        return $matrix;
    }

    public function testLargeDeterminantIsFastAndExact(): void
    {
        $matrix = self::unitLowerTimesUpper(40);
        $matrix[0] = array_fill(0, 40, 3); // first row times 3: determinant becomes 3

        $start = microtime(true);
        $result = MatrixFunctions::determinant($matrix);
        $seconds = microtime(true) - $start;

        self::assertSame(3, $result);
        self::assertLessThan(5.0, $seconds, 'MDETERM of a 40 x 40 matrix took too long');
    }

    public function testLargeDeterminantOfFloats(): void
    {
        $matrix = self::unitLowerTimesUpper(30);
        foreach ($matrix as $row => $values) {
            foreach ($values as $column => $value) {
                $matrix[$row][$column] = $value * 0.5;
            }
        }

        // Each factor 0.5 on 30 rows: 1 * 0.5^30
        self::assertEqualsWithDelta(0.5 ** 30, MatrixFunctions::determinant($matrix), 1E-18);
    }

    public function testLargeInverseIsFastAndCorrect(): void
    {
        $size = 30;
        $matrix = self::unitLowerTimesUpper($size);

        $start = microtime(true);
        $inverse = MatrixFunctions::inverse($matrix);
        $seconds = microtime(true) - $start;

        self::assertIsArray($inverse);
        self::assertLessThan(5.0, $seconds, 'MINVERSE of a 30 x 30 matrix took too long');
        // matrix * inverse is the identity matrix
        for ($row = 0; $row < $size; ++$row) {
            for ($column = 0; $column < $size; ++$column) {
                $sum = 0.0;
                for ($k = 0; $k < $size; ++$k) {
                    /** @var float[][] $inverse */
                    $sum += $matrix[$row][$k] * $inverse[$k][$column];
                }
                self::assertEqualsWithDelta($row === $column ? 1.0 : 0.0, $sum, 1E-9);
            }
        }
    }

    public function testSingularIntegerMatrix(): void
    {
        $matrix = self::unitLowerTimesUpper(20);
        $matrix[19] = $matrix[18]; // two equal rows

        self::assertSame(0, MatrixFunctions::determinant($matrix));
        self::assertSame('#NUM!', MatrixFunctions::inverse($matrix));
    }

    public function testZeroPivotNeedsRowExchange(): void
    {
        self::assertSame(-1, MatrixFunctions::determinant([[0, 1], [1, 0]]));
        self::assertSame(-1, MatrixFunctions::determinant([[0, 1, 0], [1, 0, 0], [0, 0, 1]]));
        self::assertEqualsWithDelta([[0.0, 1.0], [1.0, 0.0]], MatrixFunctions::inverse([[0, 1], [1, 0]]), 1E-12);
        self::assertEqualsWithDelta(-0.25, MatrixFunctions::determinant([[0.0, 0.5], [0.5, 0.0]]), 1E-15);
    }

    /**
     * Matrices larger than 5 x 5 use elimination. A reversed identity matrix
     * has 0 in each first pivot position, so each step needs a row exchange.
     */
    #[DataProvider('providerReversedIdentity')]
    public function testReversedIdentity(int $size, int $expectedDeterminant): void
    {
        $matrix = [];
        $floats = [];
        for ($row = 0; $row < $size; ++$row) {
            for ($column = 0; $column < $size; ++$column) {
                $matrix[$row][$column] = ($row + $column === $size - 1) ? 1 : 0;
                $floats[$row][$column] = $matrix[$row][$column] / 2;
            }
        }
        self::assertSame($expectedDeterminant, MatrixFunctions::determinant($matrix));
        self::assertEqualsWithDelta($matrix, MatrixFunctions::inverse($matrix), 1E-12);

        self::assertEqualsWithDelta($expectedDeterminant / 2 ** $size, MatrixFunctions::determinant($floats), 1E-15);
    }

    /** @return array<int, array{int, int}> */
    public static function providerReversedIdentity(): array
    {
        // The sign of the reversal permutation is -1 to the power n(n-1)/2.
        return [[6, -1], [7, -1], [8, 1], [9, 1]];
    }

    public function testBooleanEntries(): void
    {
        self::assertSame(1, MatrixFunctions::determinant([[true, false], [false, true]]));
    }

    public function testIntegerOverflowFallsBackToFloat(): void
    {
        $big = 3037000499; // its square is just below PHP_INT_MAX
        $result = MatrixFunctions::determinant([[$big, 1, 0], [1, $big, 1], [0, 1, $big]]);
        $expected = (float) $big * ((float) $big * $big - 1) - $big;
        self::assertEqualsWithDelta($expected, $result, abs($expected) * 1E-12);
    }
}
