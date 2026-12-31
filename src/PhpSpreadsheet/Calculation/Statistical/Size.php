<?php

namespace PhpOffice\PhpSpreadsheet\Calculation\Statistical;

use PhpOffice\PhpSpreadsheet\Calculation\Functions;
use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;

class Size
{
    /**
     * LARGE.
     *
     * Returns the nth largest value in a data set. You can use this function to
     *        select a value based on its relative standing.
     *
     * Excel Function:
     *        LARGE(value1[,value2[, ...]],entry)
     *
     * @param mixed $args Data values
     *
     * @return float|mixed[]|string The result, or a string containing an error.
     *            If entry is an array, the result is an array with the same dimensions.
     */
    public static function large(mixed ...$args)
    {
        $entry = array_pop($args);
        if (is_array($entry) && count(Functions::flattenArray($entry)) > 1) {
            return self::evaluateEachEntry(self::large(...), $args, $entry);
        }
        $entry = Functions::flattenSingleValue($entry);
        $aArgs = Functions::flattenArray($args);

        if ((is_numeric($entry)) && (!is_string($entry))) {
            $entry = (int) floor($entry);

            $mArgs = self::filter($aArgs);
            $count = Counts::COUNT($mArgs);
            --$entry;
            if ($count === 0 || $entry < 0 || $entry >= $count) {
                return ExcelError::NAN();
            }
            rsort($mArgs);
            /** @var float[] $mArgs */

            return $mArgs[$entry];
        }

        return ExcelError::VALUE();
    }

    /**
     * SMALL.
     *
     * Returns the nth smallest value in a data set. You can use this function to
     *        select a value based on its relative standing.
     *
     * Excel Function:
     *        SMALL(value1[,value2[, ...]],entry)
     *
     * @param mixed $args Data values
     *
     * @return float|mixed[]|string The result, or a string containing an error.
     *            If entry is an array, the result is an array with the same dimensions.
     */
    public static function small(mixed ...$args)
    {
        $entry = array_pop($args);
        if (is_array($entry) && count(Functions::flattenArray($entry)) > 1) {
            return self::evaluateEachEntry(self::small(...), $args, $entry);
        }
        $entry = Functions::flattenSingleValue($entry);
        $aArgs = Functions::flattenArray($args);

        if ((is_numeric($entry)) && (!is_string($entry))) {
            $entry = (int) floor($entry);

            $mArgs = self::filter($aArgs);
            $count = Counts::COUNT($mArgs);
            --$entry;
            if ($count === 0 || $entry < 0 || $entry >= $count) {
                return ExcelError::NAN();
            }
            sort($mArgs);
            /** @var float[] $mArgs */

            return $mArgs[$entry];
        }

        return ExcelError::VALUE();
    }

    /**
     * @param mixed[] $args Data values
     *
     * @return mixed[]
     */
    protected static function filter(array $args): array
    {
        $mArgs = [];

        foreach ($args as $arg) {
            // Is it a numeric value?
            if ((is_numeric($arg)) && (!is_string($arg))) {
                $mArgs[] = $arg;
            }
        }

        return $mArgs;
    }

    /**
     * @param mixed[] $args Data values
     * @param mixed[] $entries
     *
     * @return mixed[]
     */
    private static function evaluateEachEntry(callable $method, array $args, array $entries): array
    {
        return array_map(
            fn (mixed $entry): mixed => is_array($entry)
                ? self::evaluateEachEntry($method, $args, $entry)
                : $method($args, $entry),
            $entries
        );
    }
}
