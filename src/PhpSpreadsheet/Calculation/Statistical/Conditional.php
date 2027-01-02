<?php

namespace PhpOffice\PhpSpreadsheet\Calculation\Statistical;

use PhpOffice\PhpSpreadsheet\Calculation\Database\DAverage;
use PhpOffice\PhpSpreadsheet\Calculation\Database\DCount;
use PhpOffice\PhpSpreadsheet\Calculation\Database\DMax;
use PhpOffice\PhpSpreadsheet\Calculation\Database\DMin;
use PhpOffice\PhpSpreadsheet\Calculation\Database\DSum;
use PhpOffice\PhpSpreadsheet\Calculation\Exception as CalcException;
use PhpOffice\PhpSpreadsheet\Calculation\Functions;
use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Shared\StringHelper;

class Conditional
{
    private const CONDITION_COLUMN_NAME = 'CONDITION';
    private const VALUE_COLUMN_NAME = 'VALUE';
    private const CONDITIONAL_COLUMN_NAME = 'CONDITIONAL %d';

    /**
     * AVERAGEIF.
     *
     * Returns the average value from a range of cells that contain numbers within the list of arguments
     *
     * Excel Function:
     *        AVERAGEIF(range,condition[, average_range])
     *
     * @param mixed $range Data values, expect array
     * @param mixed $condition the criteria that defines which cells will be checked, expect null|mixed[]|string
     * @param mixed $averageRange Data values
     *
     * @return null|float|int|mixed[][]|string If a criterion is an array, the result is an array with the same dimensions
     */
    public static function AVERAGEIF(mixed $range, mixed $condition, mixed $averageRange = []): null|array|int|float|string
    {
        $arrayResult = self::evaluateArrayCriteria(__FUNCTION__, 1, [$range, $condition, $averageRange]);
        if ($arrayResult !== null) {
            return $arrayResult;
        }
        if ($condition !== null && !is_array($condition)) {
            $condition = StringHelper::convertToString($condition);
        }
        if (!is_array($range) || !is_array($averageRange) || array_key_exists(0, $range) || array_key_exists(0, $averageRange)) {
            $refError = ExcelError::REF();
            if (in_array($refError, [$range, $averageRange], true)) {
                return $refError;
            }

            throw new CalcException('Must specify range of cells, not any kind of literal');
        }
        $database = self::databaseFromRangeAndValue($range, $averageRange);
        $condition = Functions::flattenSingleValue($condition);
        $condition = [[self::CONDITION_COLUMN_NAME, self::VALUE_COLUMN_NAME], [$condition, null]];

        return DAverage::evaluate($database, self::VALUE_COLUMN_NAME, $condition);
    }

    /**
     * AVERAGEIFS.
     *
     * Counts the number of cells that contain numbers within the list of arguments
     *
     * Excel Function:
     *        AVERAGEIFS(average_range, criteria_range1, criteria1, [criteria_range2, criteria2]…)
     *
     * @param mixed $args Pairs of Ranges and Criteria
     *
     * @return null|float|int|mixed[][]|string If a criterion is an array, the result is an array with the same dimensions
     */
    public static function AVERAGEIFS(mixed ...$args): null|array|int|float|string
    {
        if (empty($args)) {
            return 0.0;
        }
        if (count($args) === 3) {
            return self::AVERAGEIF($args[1], $args[2], $args[0]);
        }
        $arrayResult = self::evaluateArrayCriteria(__FUNCTION__, 2, $args);
        if ($arrayResult !== null) {
            return $arrayResult;
        }
        foreach ($args as $arg) {
            if (is_array($arg) && array_key_exists(0, $arg)) {
                throw new CalcException('Must specify range of cells, not any kind of literal');
            }
        }

        $conditions = self::buildConditionSetForValueRange(...$args);
        $database = self::buildDatabaseWithValueRange(...$args);

        return DAverage::evaluate($database, self::VALUE_COLUMN_NAME, $conditions);
    }

    /**
     * COUNTIF.
     *
     * Counts the number of cells that contain numbers within the list of arguments
     *
     * Excel Function:
     *        COUNTIF(range,condition)
     *
     * @param mixed $range Data values, expect array
     * @param null|bool|float|int|mixed[]|string $condition the criteria that defines which cells will be counted
     *
     * @return int|mixed[][]|string If a criterion is an array, the result is an array with the same dimensions
     */
    public static function COUNTIF(mixed $range, null|array|bool|float|int|string $condition): array|string|int
    {
        $arrayResult = self::evaluateArrayCriteria(__FUNCTION__, 1, [$range, $condition]);
        if ($arrayResult !== null) {
            return $arrayResult;
        }
        if (
            !is_array($range)
            || array_key_exists(0, $range)
        ) {
            if ($range === ExcelError::REF()) {
                return $range;
            }

            throw new CalcException('Must specify range of cells, not any kind of literal');
        }
        $condition = Functions::flattenSingleValue($condition);
        $range = Functions::flattenArray($range);
        // Empty cells only match "", "=" and "<>..." criteria; keep them out of the others
        if (!is_string($condition) || ($condition !== '' && $condition !== '=' && !str_starts_with($condition, '<>'))) {
            $range = array_filter(
                $range,
                fn ($value): bool => $value !== null && $value !== ''
            );
        }

        $range = array_merge([[self::CONDITION_COLUMN_NAME]], array_chunk($range, 1));
        $condition = array_merge([[self::CONDITION_COLUMN_NAME]], [[$condition]]);

        return DCount::evaluate($range, null, $condition, false);
    }

    /**
     * COUNTIFS.
     *
     * Counts the number of cells that contain numbers within the list of arguments
     *
     * Excel Function:
     *        COUNTIFS(criteria_range1, criteria1, [criteria_range2, criteria2]…)
     *
     * @param mixed $args Pairs of Ranges and Criteria
     *
     * @return int|mixed[][]|string If a criterion is an array, the result is an array with the same dimensions
     */
    public static function COUNTIFS(mixed ...$args): array|int|string
    {
        if (empty($args)) {
            return 0;
        } elseif (count($args) === 2) {
            return self::COUNTIF(...$args);
        }
        $arrayResult = self::evaluateArrayCriteria(__FUNCTION__, 1, $args);
        if ($arrayResult !== null) {
            return $arrayResult;
        }

        $database = self::buildDatabase(...$args);
        $conditions = self::buildConditionSet(...$args);

        return DCount::evaluate($database, null, $conditions, false);
    }

    /**
     * MAXIFS.
     *
     * Returns the maximum value within a range of cells that contain numbers within the list of arguments
     *
     * Excel Function:
     *        MAXIFS(max_range, criteria_range1, criteria1, [criteria_range2, criteria2]…)
     *
     * @param mixed $args Pairs of Ranges and Criteria
     *
     * @return null|float|mixed[][]|string If a criterion is an array, the result is an array with the same dimensions
     */
    public static function MAXIFS(mixed ...$args): null|array|float|string
    {
        if (empty($args)) {
            return 0.0;
        }
        $arrayResult = self::evaluateArrayCriteria(__FUNCTION__, 2, $args);
        if ($arrayResult !== null) {
            return $arrayResult;
        }

        $conditions = self::buildConditionSetForValueRange(...$args);
        $database = self::buildDatabaseWithValueRange(...$args);

        return DMax::evaluate($database, self::VALUE_COLUMN_NAME, $conditions, false);
    }

    /**
     * MINIFS.
     *
     * Returns the minimum value within a range of cells that contain numbers within the list of arguments
     *
     * Excel Function:
     *        MINIFS(min_range, criteria_range1, criteria1, [criteria_range2, criteria2]…)
     *
     * @param mixed $args Pairs of Ranges and Criteria
     *
     * @return null|float|mixed[][]|string If a criterion is an array, the result is an array with the same dimensions
     */
    public static function MINIFS(mixed ...$args): null|array|float|string
    {
        if (empty($args)) {
            return 0.0;
        }
        $arrayResult = self::evaluateArrayCriteria(__FUNCTION__, 2, $args);
        if ($arrayResult !== null) {
            return $arrayResult;
        }

        $conditions = self::buildConditionSetForValueRange(...$args);
        $database = self::buildDatabaseWithValueRange(...$args);

        return DMin::evaluate($database, self::VALUE_COLUMN_NAME, $conditions, false);
    }

    /**
     * SUMIF.
     *
     * Totals the values of cells that contain numbers within the list of arguments
     *
     * Excel Function:
     *        SUMIF(range, criteria, [sum_range])
     *
     * @param mixed $range Data values, expecting array
     * @param mixed $sumRange Data values, expecting array
     *
     * @return null|float|mixed[][]|string If a criterion is an array, the result is an array with the same dimensions
     */
    public static function SUMIF(mixed $range, mixed $condition, mixed $sumRange = []): null|array|float|string
    {
        $arrayResult = self::evaluateArrayCriteria(__FUNCTION__, 1, [$range, $condition, $sumRange]);
        if ($arrayResult !== null) {
            return $arrayResult;
        }
        if (
            !is_array($range)
            || array_key_exists(0, $range)
            || !is_array($sumRange)
            || array_key_exists(0, $sumRange)
        ) {
            $refError = ExcelError::REF();
            if (in_array($refError, [$range, $sumRange], true)) {
                return $refError;
            }

            throw new CalcException('Must specify range of cells, not any kind of literal');
        }
        $database = self::databaseFromRangeAndValue($range, $sumRange);
        $condition = Functions::flattenSingleValue($condition);
        $condition = [[self::CONDITION_COLUMN_NAME, self::VALUE_COLUMN_NAME], [$condition, null]];

        return DSum::evaluate($database, self::VALUE_COLUMN_NAME, $condition);
    }

    /**
     * SUMIFS.
     *
     * Counts the number of cells that contain numbers within the list of arguments
     *
     * Excel Function:
     *        SUMIFS(average_range, criteria_range1, criteria1, [criteria_range2, criteria2]…)
     *
     * @param mixed $args Pairs of Ranges and Criteria
     *
     * @return null|float|mixed[][]|string If a criterion is an array, the result is an array with the same dimensions
     */
    public static function SUMIFS(mixed ...$args): null|array|float|string
    {
        if (empty($args)) {
            return 0.0;
        } elseif (count($args) === 3) {
            return self::SUMIF($args[1], $args[2], $args[0]);
        }
        $arrayResult = self::evaluateArrayCriteria(__FUNCTION__, 2, $args);
        if ($arrayResult !== null) {
            return $arrayResult;
        }

        $conditions = self::buildConditionSetForValueRange(...$args);
        $database = self::buildDatabaseWithValueRange(...$args);

        return DSum::evaluate($database, self::VALUE_COLUMN_NAME, $conditions);
    }

    /**
     * When a criterion is an array, as in COUNTIF(A1:A9,{"x","y"}), Excel evaluates the function
     * once for each of its values. When more than one criterion is an array, the values
     * at the same position belong together; a single row or column is repeated.
     *
     * @param mixed[] $args
     *
     * @return null|mixed[][] null if no criterion has more than one value
     */
    private static function evaluateArrayCriteria(string $function, int $firstCriterion, array $args): ?array
    {
        $criteria = [];
        $rows = $columns = 1;
        for ($argument = $firstCriterion; $argument < count($args); $argument += 2) {
            if (is_array($args[$argument])) {
                $matrix = array_map(
                    fn ($row): array => is_array($row) ? array_values($row) : [$row],
                    array_values($args[$argument])
                );
                $criteria[$argument] = $matrix;
                $rows = max($rows, count($matrix));
                $columns = max($columns, count($matrix[0] ?? []));
            }
        }
        if ($rows === 1 && $columns === 1) {
            return null;
        }

        /** @var callable */
        $callable = [self::class, $function];
        $evaluated = [];
        $result = [];
        for ($row = 0; $row < $rows; ++$row) {
            for ($column = 0; $column < $columns; ++$column) {
                $isComplete = true;
                foreach ($criteria as $argument => $matrix) {
                    $matrixRow = $matrix[count($matrix) === 1 ? 0 : $row] ?? [];
                    $matrixColumn = count($matrixRow) === 1 ? 0 : $column;
                    $isComplete = $isComplete && array_key_exists($matrixColumn, $matrixRow);
                    $args[$argument] = $matrixRow[$matrixColumn] ?? null;
                }
                if (!$isComplete) {
                    $result[$row][$column] = ExcelError::NA();

                    continue;
                }
                // The criteria are often a range which has the same value many times
                $key = serialize(array_intersect_key($args, $criteria));
                $evaluated[$key] ??= $callable(...$args);
                $result[$row][$column] = $evaluated[$key];
            }
        }

        return $result;
    }

    /**
     * @param mixed[] $args
     *
     * @return mixed[][]
     */
    private static function buildConditionSet(...$args): array
    {
        $conditions = self::buildConditions(1, ...$args);

        return array_map(null, ...$conditions);
    }

    /**
     * @param mixed[] $args
     *
     * @return mixed[][]
     */
    private static function buildConditionSetForValueRange(...$args): array
    {
        $conditions = self::buildConditions(2, ...$args);

        if (count($conditions) === 1) {
            return array_map(
                fn ($value): array => [$value],
                $conditions[0]
            );
        }

        return array_map(null, ...$conditions);
    }

    /**
     * @param mixed[] $args
     *
     * @return mixed[][]
     */
    private static function buildConditions(int $startOffset, ...$args): array
    {
        $conditions = [];

        $pairCount = 1;
        $argumentCount = count($args);
        for ($argument = $startOffset; $argument < $argumentCount; $argument += 2) {
            $conditions[] = array_merge([sprintf(self::CONDITIONAL_COLUMN_NAME, $pairCount)], [$args[$argument]]);
            ++$pairCount;
        }

        return $conditions;
    }

    /**
     * @param mixed[] $args
     *
     * @return mixed[]
     */
    private static function buildDatabase(...$args): array
    {
        $database = [];

        return self::buildDataSet(0, $database, ...$args);
    }

    /**
     * @param mixed[] $args
     *
     * @return mixed[]
     */
    private static function buildDatabaseWithValueRange(...$args): array
    {
        $database = [];
        $database[] = array_merge(
            [self::VALUE_COLUMN_NAME],
            Functions::flattenArray($args[0])
        );

        return self::buildDataSet(1, $database, ...$args);
    }

    /**
     * @param mixed[][] $database
     * @param mixed[] $args
     *
     * @return mixed[]
     */
    private static function buildDataSet(int $startOffset, array $database, ...$args): array
    {
        $pairCount = 1;
        $argumentCount = count($args);
        for ($argument = $startOffset; $argument < $argumentCount; $argument += 2) {
            $database[] = array_merge(
                [sprintf(self::CONDITIONAL_COLUMN_NAME, $pairCount)],
                Functions::flattenArray($args[$argument])
            );
            ++$pairCount;
        }

        return array_map(null, ...$database);
    }

    /**
     * @param mixed[] $range
     * @param mixed[] $valueRange
     *
     * @return mixed[]
     */
    private static function databaseFromRangeAndValue(array $range, array $valueRange = []): array
    {
        $valueRange = Functions::flattenArray(self::alignValueRange($range, $valueRange));
        $range = Functions::flattenArray($range);
        if (empty($valueRange)) {
            $valueRange = $range;
        }

        $database = array_map(null, array_merge([self::CONDITION_COLUMN_NAME], $range), array_merge([self::VALUE_COLUMN_NAME], $valueRange));

        return $database;
    }

    /**
     * Excel uses the cells which start at the top left cell of the value range
     * and have the same size and shape as the range.
     *
     * @param mixed[] $range
     * @param mixed[] $valueRange
     *
     * @return mixed[]
     */
    private static function alignValueRange(array $range, array $valueRange): array
    {
        $firstRow = array_key_first($range);
        $firstValueRow = array_key_first($valueRange);
        if (!is_int($firstRow) || !is_int($firstValueRow) || !is_array($range[$firstRow]) || !is_array($valueRange[$firstValueRow])) {
            return $valueRange;
        }
        $firstColumn = array_key_first($range[$firstRow]);
        $firstValueColumn = array_key_first($valueRange[$firstValueRow]);
        if (!is_string($firstColumn) || !is_string($firstValueColumn)) {
            return $valueRange;
        }
        $rowOffset = $firstValueRow - $firstRow;
        $columnOffset = Coordinate::columnIndexFromString($firstValueColumn) - Coordinate::columnIndexFromString($firstColumn);
        $valueColumns = [];
        foreach (array_keys($range[$firstRow]) as $column) {
            $valueColumns[$column] = Coordinate::stringFromColumnIndex(Coordinate::columnIndexFromString((string) $column) + $columnOffset);
        }

        $aligned = [];
        foreach ($range as $row => $columns) {
            if (!is_int($row) || !is_array($columns)) {
                return $valueRange;
            }
            $valueRow = $valueRange[$row + $rowOffset] ?? [];
            foreach (array_keys($columns) as $column) {
                $aligned[] = is_array($valueRow) ? ($valueRow[$valueColumns[$column] ?? ''] ?? null) : null;
            }
        }

        return $aligned;
    }
}
