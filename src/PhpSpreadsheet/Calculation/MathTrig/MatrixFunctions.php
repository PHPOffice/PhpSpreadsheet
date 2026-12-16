<?php

namespace PhpOffice\PhpSpreadsheet\Calculation\MathTrig;

use Matrix\Builder;
use Matrix\Div0Exception as MatrixDiv0Exception;
use Matrix\Exception as MatrixException;
use Matrix\Matrix;
use PhpOffice\PhpSpreadsheet\Calculation\Exception;
use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;

class MatrixFunctions
{
    /**
     * Up to this size, MDETERM and MINVERSE use the cofactor method of markbaker/matrix,
     * whose results are exact for the usual small matrices.
     * Its time grows with the factorial of the size, so larger matrices use elimination in cubic time.
     */
    private const COFACTOR_MAXIMUM_SIZE = 5;

    /**
     * Convert parameter to Matrix.
     *
     * @param mixed $matrixValues A matrix of values
     */
    private static function getMatrix(mixed $matrixValues): Matrix
    {
        $matrixData = [];
        if (!is_array($matrixValues)) {
            $matrixValues = [[$matrixValues]];
        }

        $row = 0;
        foreach ($matrixValues as $matrixRow) {
            if (!is_array($matrixRow)) {
                $matrixRow = [$matrixRow];
            }
            $column = 0;
            foreach ($matrixRow as $matrixCell) {
                if ((is_string($matrixCell)) || ($matrixCell === null)) {
                    throw new Exception(ExcelError::VALUE());
                }
                $matrixData[$row][$column] = $matrixCell;
                ++$column;
            }
            ++$row;
        }

        return new Matrix($matrixData);
    }

    /**
     * The values of a matrix as numbers: true and false become 1 and 0, and padding becomes 0.
     *
     * @return array<int, array<int, float|int>>
     */
    private static function numericGrid(Matrix $matrix): array
    {
        $grid = [];
        foreach (array_values($matrix->toArray()) as $row => $values) {
            if (!is_array($values)) {
                $values = [$values];
            }
            foreach (array_values($values) as $column => $value) {
                $grid[$row][$column] = match (true) {
                    is_int($value), is_float($value) => $value,
                    is_bool($value) => (int) $value,
                    is_numeric($value) => 0 + $value,
                    default => 0,
                };
            }
        }

        return $grid;
    }

    /**
     * Determinant of a square matrix, by elimination in cubic time.
     *
     * @param array<int, array<int, float|int>> $grid
     */
    private static function determinantOf(array $grid): float|int
    {
        if (!self::allIntegers($grid)) {
            return self::floatDeterminant($grid);
        }
        /** @var array<int, array<int, int>> $grid */
        $determinant = self::integerDeterminant($grid);
        if ($determinant !== null) {
            return $determinant;
        }

        // An intermediate value is too large for an integer.
        // The determinant of a matrix of integers is an integer.
        return round(self::floatDeterminant($grid));
    }

    /** @param array<int, array<int, float|int>> $grid */
    private static function allIntegers(array $grid): bool
    {
        foreach ($grid as $values) {
            foreach ($values as $value) {
                if (!is_int($value)) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * Fraction-free elimination (Bareiss): each division is exact, so all values stay integers.
     * Returns null if an intermediate value is too large for an integer.
     *
     * @param array<int, array<int, int>> $grid
     */
    private static function integerDeterminant(array $grid): ?int
    {
        $size = count($grid);
        $sign = 1;
        $previousPivot = 1;
        for ($k = 0; $k < $size - 1; ++$k) {
            if ($grid[$k][$k] === 0) {
                $swap = null;
                for ($row = $k + 1; $row < $size; ++$row) {
                    if ($grid[$row][$k] !== 0) {
                        $swap = $row;

                        break;
                    }
                }
                if ($swap === null) {
                    return 0;
                }
                [$grid[$k], $grid[$swap]] = [$grid[$swap], $grid[$k]];
                $sign = -$sign;
            }
            for ($row = $k + 1; $row < $size; ++$row) {
                for ($column = $k + 1; $column < $size; ++$column) {
                    $value = $grid[$row][$column] * $grid[$k][$k] - $grid[$row][$k] * $grid[$k][$column];
                    if (!is_int($value)) {
                        return null; // too large for an integer
                    }
                    $grid[$row][$column] = intdiv($value, $previousPivot);
                }
            }
            $previousPivot = $grid[$k][$k];
        }

        return $sign * $grid[$size - 1][$size - 1];
    }

    /**
     * Gaussian elimination with partial pivoting.
     *
     * @param array<int, array<int, float|int>> $grid
     */
    private static function floatDeterminant(array $grid): float
    {
        $size = count($grid);
        $determinant = 1.0;
        for ($k = 0; $k < $size; ++$k) {
            $pivotRow = self::pivotRow($grid, $k);
            if ($grid[$pivotRow][$k] == 0) {
                return 0.0;
            }
            if ($pivotRow !== $k) {
                [$grid[$k], $grid[$pivotRow]] = [$grid[$pivotRow], $grid[$k]];
                $determinant = -$determinant;
            }
            $determinant *= $grid[$k][$k];
            for ($row = $k + 1; $row < $size; ++$row) {
                $factor = $grid[$row][$k] / $grid[$k][$k];
                for ($column = $k + 1; $column < $size; ++$column) {
                    $grid[$row][$column] -= $factor * $grid[$k][$column];
                }
            }
        }

        return $determinant;
    }

    /**
     * Inverse of a square matrix, by Gauss-Jordan elimination with partial pivoting in cubic time.
     * Returns null if the matrix is singular.
     *
     * @param array<int, array<int, float|int>> $grid
     *
     * @return null|array<int, array<int, float>>
     */
    private static function inverseOf(array $grid): ?array
    {
        if (self::determinantOf($grid) == 0) {
            return null;
        }
        $size = count($grid);
        $inverse = [];
        for ($row = 0; $row < $size; ++$row) {
            for ($column = 0; $column < $size; ++$column) {
                $inverse[$row][$column] = ($row === $column) ? 1.0 : 0.0;
            }
        }
        for ($k = 0; $k < $size; ++$k) {
            $pivotRow = self::pivotRow($grid, $k);
            if ($grid[$pivotRow][$k] == 0) {
                return null;
            }
            if ($pivotRow !== $k) {
                [$grid[$k], $grid[$pivotRow]] = [$grid[$pivotRow], $grid[$k]];
                [$inverse[$k], $inverse[$pivotRow]] = [$inverse[$pivotRow], $inverse[$k]];
            }
            $pivot = $grid[$k][$k];
            for ($column = 0; $column < $size; ++$column) {
                $grid[$k][$column] /= $pivot;
                $inverse[$k][$column] /= $pivot;
            }
            for ($row = 0; $row < $size; ++$row) {
                $factor = $grid[$row][$k];
                if ($row === $k || $factor == 0) {
                    continue;
                }
                for ($column = 0; $column < $size; ++$column) {
                    $grid[$row][$column] -= $factor * $grid[$k][$column];
                    $inverse[$row][$column] -= $factor * $inverse[$k][$column];
                }
            }
        }

        return $inverse;
    }

    /**
     * The row, from row $k down, with the largest absolute value in column $k.
     *
     * @param array<int, array<int, float|int>> $grid
     */
    private static function pivotRow(array $grid, int $k): int
    {
        $pivotRow = $k;
        $size = count($grid);
        for ($row = $k + 1; $row < $size; ++$row) {
            if (abs($grid[$row][$k]) > abs($grid[$pivotRow][$k])) {
                $pivotRow = $row;
            }
        }

        return $pivotRow;
    }

    /**
     * SEQUENCE.
     *
     * Generates a list of sequential numbers in an array.
     *
     * Excel Function:
     *      SEQUENCE(rows,[columns],[start],[step])
     *
     * @param mixed $rows the number of rows to return, defaults to 1
     * @param mixed $columns the number of columns to return, defaults to 1
     * @param mixed $start the first number in the sequence, defaults to 1
     * @param mixed $step the amount to increment each subsequent value in the array, defaults to 1
     *
     * @return array<mixed>|string The resulting array, or a string containing an error
     */
    public static function sequence(mixed $rows = 1, mixed $columns = 1, mixed $start = 1, mixed $step = 1): string|array
    {
        try {
            $rows = (int) Helpers::validateNumericNullSubstitution($rows, 1);
            Helpers::validatePositive($rows);
            $columns = (int) Helpers::validateNumericNullSubstitution($columns, 1);
            Helpers::validatePositive($columns);
            $start = Helpers::validateNumericNullSubstitution($start, 1);
            $step = Helpers::validateNumericNullSubstitution($step, 1);
        } catch (Exception $e) {
            return $e->getMessage();
        }

        if ($step === 0) {
            return array_chunk(
                array_fill(0, $rows * $columns, $start),
                max($columns, 1)
            );
        }

        return array_chunk(
            range($start, $start + (($rows * $columns - 1) * $step), $step),
            max($columns, 1)
        );
    }

    /**
     * MDETERM.
     *
     * Returns the matrix determinant of an array.
     *
     * Excel Function:
     *        MDETERM(array)
     *
     * @param mixed $matrixValues A matrix of values
     *
     * @return float|string The result, or a string containing an error
     */
    public static function determinant(mixed $matrixValues)
    {
        try {
            $matrix = self::getMatrix($matrixValues);
            if (!$matrix->isSquare()) {
                return ExcelError::VALUE();
            }
            if ($matrix->rows <= self::COFACTOR_MAXIMUM_SIZE) {
                return $matrix->determinant();
            }

            return self::determinantOf(self::numericGrid($matrix));
        } catch (MatrixException) {
            return ExcelError::VALUE();
        } catch (Exception $e) {
            return $e->getMessage();
        }
    }

    /**
     * MINVERSE.
     *
     * Returns the inverse matrix for the matrix stored in an array.
     *
     * Excel Function:
     *        MINVERSE(array)
     *
     * @param mixed $matrixValues A matrix of values
     *
     * @return array<mixed>|string The result, or a string containing an error
     */
    public static function inverse(mixed $matrixValues): array|string
    {
        try {
            $matrix = self::getMatrix($matrixValues);
            if (!$matrix->isSquare()) {
                return ExcelError::VALUE();
            }
            if ($matrix->rows <= self::COFACTOR_MAXIMUM_SIZE) {
                return $matrix->inverse()->toArray();
            }

            return self::inverseOf(self::numericGrid($matrix)) ?? ExcelError::NAN();
        } catch (MatrixDiv0Exception) {
            return ExcelError::NAN();
        } catch (MatrixException) {
            return ExcelError::VALUE();
        } catch (Exception $e) {
            return $e->getMessage();
        }
    }

    /**
     * MMULT.
     *
     * @param mixed $matrixData1 A matrix of values
     * @param mixed $matrixData2 A matrix of values
     *
     * @return array<mixed>|string The result, or a string containing an error
     */
    public static function multiply(mixed $matrixData1, mixed $matrixData2): array|string
    {
        try {
            $matrixA = self::getMatrix($matrixData1);
            $matrixB = self::getMatrix($matrixData2);

            return $matrixA->multiply($matrixB)->toArray();
        } catch (MatrixException) {
            return ExcelError::VALUE();
        } catch (Exception $e) {
            return $e->getMessage();
        }
    }

    /**
     * MUnit.
     *
     * @param mixed $dimension Number of rows and columns
     *
     * @return array<mixed>|string The result, or a string containing an error
     */
    public static function identity(mixed $dimension)
    {
        try {
            $dimension = (int) Helpers::validateNumericNullBool($dimension);
            Helpers::validatePositive($dimension, ExcelError::VALUE());
            $matrix = Builder::createIdentityMatrix($dimension, 0)->toArray();

            return $matrix;
        } catch (Exception $e) {
            return $e->getMessage();
        }
    }
}
