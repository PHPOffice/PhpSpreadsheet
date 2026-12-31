<?php

namespace PhpOffice\PhpSpreadsheet\Calculation\Statistical;

use PhpOffice\PhpSpreadsheet\Calculation\Exception;
use PhpOffice\PhpSpreadsheet\Calculation\Functions;
use PhpOffice\PhpSpreadsheet\Calculation\Information\ErrorValue;
use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;

class Percentiles
{
    public const RANK_SORT_DESCENDING = 0;

    public const RANK_SORT_ASCENDING = 1;

    /**
     * PERCENTILE.
     *
     * Returns the nth percentile of values in a range..
     *
     * Excel Function:
     *        PERCENTILE(value1[,value2[, ...]],entry)
     *
     * @param mixed $args Data values
     *
     * @return float|string The result, or a string containing an error
     */
    public static function PERCENTILE(mixed ...$args)
    {
        $aArgs = Functions::flattenArray($args);

        // Calculate
        $entry = array_pop($aArgs);

        try {
            $entry = StatisticalValidations::validateFloat($entry);
        } catch (Exception $e) {
            return $e->getMessage();
        }

        if (($entry < 0) || ($entry > 1)) {
            return ExcelError::NAN();
        }

        $mArgs = self::percentileFilterValues($aArgs);
        $mValueCount = count($mArgs);
        if ($mValueCount > 0) {
            sort($mArgs);
            /** @var float[] $mArgs */
            $count = Counts::COUNT($mArgs);
            $index = $entry * ($count - 1);
            $indexFloor = floor($index);
            $iBase = (int) $indexFloor;
            if ($index == $indexFloor) {
                return $mArgs[$iBase];
            }
            $iNext = $iBase + 1;
            $iProportion = $index - $iBase;

            return $mArgs[$iBase] + (($mArgs[$iNext] - $mArgs[$iBase]) * $iProportion);
        }

        return ExcelError::NAN();
    }

    /**
     * PERCENTILE.EXC.
     *
     * Returns the k-th percentile of values in a range, where k is between 0 and 1, exclusive.
     *
     * Excel Function:
     *        PERCENTILE.EXC(array,k)
     *
     * @param mixed $dataSet An array of, or a reference to, the data values
     * @param mixed $entry The (float) percentile, greater than 0 and less than 1
     *
     * @return float|string The result, or a string containing an error
     */
    public static function percentileExclusive(mixed $dataSet, mixed $entry): float|string
    {
        $dataSet = Functions::flattenArray($dataSet);
        $entry = Functions::flattenSingleValue($entry) ?? 0;

        try {
            self::validateNoErrors([...$dataSet, $entry]);
            $entry = StatisticalValidations::validateFloat($entry);
        } catch (Exception $e) {
            return $e->getMessage();
        }

        $values = self::sortedNumbers($dataSet);
        $count = count($values);
        $position = self::removeFloatNoise($entry * ($count + 1));
        // Covers an empty data set, and any percentile outside of the range 1/(n+1) to n/(n+1)
        if ($position < 1 || $position > $count) {
            return ExcelError::NAN();
        }

        $rank = (int) floor($position);
        $lower = $values[$rank - 1];
        if ($position == $rank) {
            return $lower;
        }

        return $lower + ($values[$rank] - $lower) * ($position - $rank);
    }

    /**
     * PERCENTRANK.
     *
     * Returns the rank of a value in a data set as a percentage of the data set.
     * Note that the returned rank is simply rounded to the appropriate significant digits,
     *      rather than floored (as MS Excel), so value 3 for a value set of  1, 2, 3, 4 will return
     *      0.667 rather than 0.666
     *
     * @param mixed $valueSet An array of (float) values, or a reference to, a list of numbers
     * @param mixed $value The number whose rank you want to find
     * @param mixed $significance The (integer) number of significant digits for the returned percentage value
     *
     * @return float|string (string if result is an error)
     */
    public static function PERCENTRANK(mixed $valueSet, mixed $value, mixed $significance = 3): string|float
    {
        $valueSet = Functions::flattenArray($valueSet);
        $value = Functions::flattenSingleValue($value);
        $significance = ($significance === null) ? 3 : Functions::flattenSingleValue($significance);

        try {
            $value = StatisticalValidations::validateFloat($value);
            $significance = StatisticalValidations::validateInt($significance);
        } catch (Exception $e) {
            return $e->getMessage();
        }

        /** @var array<float|int|numeric-string> */
        $valueSet = self::rankFilterValues($valueSet);
        $valueCount = count($valueSet);
        if ($valueCount == 0) {
            return ExcelError::NA();
        }
        sort($valueSet, SORT_NUMERIC);

        $valueAdjustor = $valueCount - 1;
        if (($value < $valueSet[0]) || ($value > $valueSet[$valueAdjustor])) {
            return ExcelError::NA();
        }

        $pos = array_search($value, $valueSet);
        if ($pos === false) {
            /** @var float[] $valueSet */
            $pos = 0;
            $testValue = $valueSet[0];
            while ($testValue < $value) {
                $testValue = $valueSet[++$pos];
            }
            --$pos;
            $pos += (($value - $valueSet[$pos]) / ($testValue - $valueSet[$pos]));
        }

        return round(((float) $pos) / $valueAdjustor, $significance);
    }

    /**
     * PERCENTRANK.EXC.
     *
     * Returns the rank of a value in a data set as a percentage (0 to 1, exclusive) of the data set.
     * The result is truncated, not rounded, to the requested number of significant digits, as in MS Excel.
     *
     * Excel Function:
     *        PERCENTRANK.EXC(array,x,[significance])
     *
     * @param mixed $valueSet An array of, or a reference to, the data values
     * @param mixed $value The (float) number whose rank you want to find
     * @param mixed $significance The (integer) number of significant digits for the returned percentage value
     *
     * @return float|string The result, or a string containing an error
     */
    public static function percentRankExclusive(mixed $valueSet, mixed $value, mixed $significance = 3): float|string
    {
        $valueSet = Functions::flattenArray($valueSet);
        $value = Functions::flattenSingleValue($value) ?? 0;
        $significance = Functions::flattenSingleValue($significance) ?? 3;

        try {
            self::validateNoErrors([...$valueSet, $value, $significance]);
            $value = StatisticalValidations::validateFloat($value);
            $significance = StatisticalValidations::validateInt($significance);
        } catch (Exception $e) {
            return $e->getMessage();
        }

        $values = self::sortedNumbers($valueSet);
        $count = count($values);
        if ($count === 0 || $significance < 1) {
            return ExcelError::NAN();
        }
        if ($value < $values[0] || $value > $values[$count - 1]) {
            return ExcelError::NA();
        }

        $below = count(array_filter($values, fn (float $number): bool => $number < $value));
        if ($values[$below] == $value) {
            $rank = $below + 1;
        } else {
            $lower = $values[$below - 1];
            $rank = $below + ($value - $lower) / ($values[$below] - $lower);
        }

        // A float has no more than 15 reliable digits
        $multiplier = 10 ** min($significance, 15);

        return floor(self::removeFloatNoise($rank / ($count + 1) * $multiplier)) / $multiplier;
    }

    /**
     * QUARTILE.
     *
     * Returns the quartile of a data set.
     *
     * Excel Function:
     *        QUARTILE(value1[,value2[, ...]],entry)
     *
     * @param mixed $args Data values
     *
     * @return float|string The result, or a string containing an error
     */
    public static function QUARTILE(mixed ...$args)
    {
        $aArgs = Functions::flattenArray($args);
        $entry = array_pop($aArgs);

        try {
            $entry = StatisticalValidations::validateFloat($entry);
        } catch (Exception $e) {
            return $e->getMessage();
        }

        $entry = floor($entry);
        $entry /= 4;
        if (($entry < 0) || ($entry > 1)) {
            return ExcelError::NAN();
        }

        return self::PERCENTILE($aArgs, $entry);
    }

    /**
     * QUARTILE.EXC.
     *
     * Returns the quartile of a data set, based on percentile values from 0 to 1, exclusive.
     *
     * Excel Function:
     *        QUARTILE.EXC(array,quart)
     *
     * @param mixed $dataSet An array of, or a reference to, the data values
     * @param mixed $entry The (integer) quartile, from 1 to 3
     *
     * @return float|string The result, or a string containing an error
     */
    public static function quartileExclusive(mixed $dataSet, mixed $entry): float|string
    {
        $dataSet = Functions::flattenArray($dataSet);
        $entry = Functions::flattenSingleValue($entry) ?? 0;

        try {
            self::validateNoErrors([...$dataSet, $entry]);
            $entry = StatisticalValidations::validateInt($entry);
        } catch (Exception $e) {
            return $e->getMessage();
        }

        return self::percentileExclusive($dataSet, $entry / 4);
    }

    /**
     * RANK.
     *
     * Returns the rank of a number in a list of numbers.
     *
     * @param mixed $value The number whose rank you want to find
     * @param mixed $valueSet An array of float values, or a reference to, a list of numbers
     * @param mixed $order Order to sort the values in the value set
     *
     * @return float|string The result, or a string containing an error (0 = Descending, 1 = Ascending)
     */
    public static function RANK(mixed $value, mixed $valueSet, mixed $order = self::RANK_SORT_DESCENDING)
    {
        $value = Functions::flattenSingleValue($value);
        $valueSet = Functions::flattenArray($valueSet);
        $order = ($order === null) ? self::RANK_SORT_DESCENDING : Functions::flattenSingleValue($order);

        try {
            $value = StatisticalValidations::validateFloat($value);
            $order = StatisticalValidations::validateInt($order);
        } catch (Exception $e) {
            return $e->getMessage();
        }

        /** @var array<float|int|numeric-string> */
        $valueSet = self::rankFilterValues($valueSet);
        if ($order === self::RANK_SORT_DESCENDING) {
            rsort($valueSet, SORT_NUMERIC);
        } else {
            sort($valueSet, SORT_NUMERIC);
        }

        $pos = array_search($value, $valueSet);
        if ($pos === false) {
            return ExcelError::NA();
        }

        return ++$pos;
    }

    /**
     * RANK.AVG.
     *
     * Returns the rank of a number in a list of numbers.
     * If more than one value has the same rank, the average rank is returned.
     *
     * Excel Function:
     *        RANK.AVG(number,ref,[order])
     *
     * @param mixed $value The (float) number whose rank you want to find
     * @param mixed $valueSet An array of, or a reference to, a list of numbers
     * @param mixed $order Order to sort the values in the value set (0 = Descending, any other number = Ascending)
     *
     * @return float|string The result, or a string containing an error
     */
    public static function rankAverage(mixed $value, mixed $valueSet, mixed $order = 0): float|string
    {
        $value = Functions::flattenSingleValue($value) ?? 0;
        $valueSet = Functions::flattenArray($valueSet);
        $order = Functions::flattenSingleValue($order) ?? self::RANK_SORT_DESCENDING;

        try {
            self::validateNoErrors([$value, ...$valueSet, $order]);
            $value = StatisticalValidations::validateFloat($value);
            $order = StatisticalValidations::validateFloat($order);
        } catch (Exception $e) {
            return $e->getMessage();
        }

        $before = $ties = 0;
        foreach (self::sortedNumbers($valueSet) as $number) {
            if ($number == $value) {
                ++$ties;
            } elseif (($order == self::RANK_SORT_DESCENDING) === ($number > $value)) {
                ++$before;
            }
        }
        if ($ties === 0) {
            return ExcelError::NA();
        }

        return $before + ($ties + 1) / 2;
    }

    /**
     * @param mixed[] $values
     */
    private static function validateNoErrors(array $values): void
    {
        foreach ($values as $value) {
            if (is_string($value) && ErrorValue::isError($value, true)) {
                throw new Exception($value);
            }
        }
    }

    /**
     * Only numbers count: text, booleans and empty cells are ignored.
     *
     * @param mixed[] $dataSet
     *
     * @return list<float>
     */
    private static function sortedNumbers(array $dataSet): array
    {
        $numbers = [];
        foreach ($dataSet as $value) {
            if (is_int($value) || is_float($value)) {
                $numbers[] = (float) $value;
            }
        }
        sort($numbers);

        return $numbers;
    }

    /**
     * Results such as 1 / 49 * 49 = 0.9999999999999999 should be treated as whole numbers.
     */
    private static function removeFloatNoise(float $number): float
    {
        $rounded = round($number);

        return (abs($number - $rounded) <= 4 * PHP_FLOAT_EPSILON * max(1.0, abs($number))) ? $rounded : $number;
    }

    /**
     * @param mixed[] $dataSet
     *
     * @return mixed[]
     */
    protected static function percentileFilterValues(array $dataSet): array
    {
        return array_filter(
            $dataSet,
            fn ($value): bool => is_numeric($value) && !is_string($value)
        );
    }

    /**
     * @param mixed[] $dataSet
     *
     * @return mixed[]
     */
    protected static function rankFilterValues(array $dataSet): array
    {
        return array_filter(
            $dataSet,
            fn ($value): bool => is_numeric($value)
        );
    }
}
