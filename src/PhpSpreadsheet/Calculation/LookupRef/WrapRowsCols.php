<?php

namespace PhpOffice\PhpSpreadsheet\Calculation\LookupRef;

use PhpOffice\PhpSpreadsheet\Calculation\Functions;
use PhpOffice\PhpSpreadsheet\Calculation\LookupRef\ChooseRowsEtc;
use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;

/**
 * Implementation of the WRAPROWS and WRAPCOLS functions.
 *
 * Both functions operate on a one‑dimensional vector (either a row or a column).
 * WRAPROWS splits the vector into rows of a given size; WRAPCOLS does the same
 * but returns the result transposed (i.e. as columns).
 */
class WrapRowsCols
{
    /**
     * WRAPROWS – Wrap a one‑dimensional vector into rows.
     *
     * @param mixed $vector   The input vector – may be a scalar, a row array, or a column array
     * @param mixed $wrapCount The number of values per row (must be >= 1)
     * @param mixed $padWith   Value used for padding the last row (default #N/A)
     *
     * @return array|string The wrapped matrix or an Excel error string
     */
    public static function wrapRows(mixed $vector, mixed $wrapCount, mixed $padWith = null): array|string
    {
        // Validate wrap count
        if (!is_numeric($wrapCount)) {
            return ExcelError::VALUE();
        }
        $wrapCount = (int) $wrapCount;
        if ($wrapCount < 1) {
            return ExcelError::NAN();
        }

        // Default pad value if not provided
        if ($padWith === null) {
            $padWith = ExcelError::NA();
        }

        // Normalise the input vector to a flat 1‑dimensional PHP array
        if (is_array($vector)) {
            // Use existing helper to flatten any nested array structure
            $flat = Functions::flattenArray2($vector);
        } else {
            // Scalar input – treat as a single‑element vector
            $flat = [$vector];
        }

        $total = count($flat);
        if ($total === 0) {
            return [];
        }

        // Determine number of rows needed
        $rows = (int) ceil($total / $wrapCount);
        $baseCount = intdiv($total, $rows);
        $extra = $total % $rows; // first $extra rows get one extra element
        $result = [];
        $idx = 0;
        for ($r = 0; $r < $rows; ++$r) {
            $rowLength = $baseCount + ($r < $extra ? 1 : 0);
            $row = [];
            for ($c = 0; $c < $wrapCount; ++$c) {
                if ($c < $rowLength && $idx < $total) {
                    $row[] = $flat[$idx++];
                } else {
                    $row[] = $padWith;
                }
            }
            $result[] = $row;
        }

        // If the original vector had fewer elements than wrapCount and only one row,
        // Excel does not pad the row; adjust to match expected behaviour.
        if ($total < $wrapCount && count($result) === 1) {
            $result[0] = array_slice($result[0], 0, $total);
        }
        // If the original vector had fewer elements than wrapCount and only one row,
        // Excel does not pad the row; adjust to match expected behaviour.
        if ($total < $wrapCount && count($result) === 1) {
            $result[0] = array_slice($result[0], 0, $total);
        }
        return $result;
    }

    /**
     * WRAPCOLS – Wrap a one‑dimensional vector into columns.
     *
     * Implemented by delegating to wrapRows and then transposing the result.
     */
    public static function wrapCols(mixed $vector, mixed $wrapCount, mixed $padWith = null): array|string
    {
        // Validate wrap count (same as wrapRows)
        if (!is_numeric($wrapCount)) {
            return ExcelError::VALUE();
        }
        $wrapCount = (int) $wrapCount;
        if ($wrapCount < 1) {
            return ExcelError::NAN();
        }
        // Default pad value
        if ($padWith === null) {
            $padWith = ExcelError::NA();
        }
        // Normalise vector to flat array
        if (is_array($vector)) {
            $flat = Functions::flattenArray2($vector);
        } else {
            $flat = [$vector];
        }
        $total = count($flat);
        if ($total === 0) {
            return [];
        }
        // Determine number of rows needed
        $rows = (int) ceil($total / $wrapCount);
        $result = [];
        for ($r = 0; $r < $rows; ++$r) {
            $row = [];
            for ($c = 0; $c < $wrapCount; ++$c) {
                $idx = $c * $rows + $r; // column‑wise index
                if ($idx < $total) {
                    $row[] = $flat[$idx];
                } else {
                    $row[] = $padWith;
                }
            }
            $result[] = $row;
        }
        // Trim padding if only one row and total < wrapCount
        if ($total < $wrapCount && count($result) === 1) {
            $result[0] = array_slice($result[0], 0, $total);
        }
        return $result;
    }
}
