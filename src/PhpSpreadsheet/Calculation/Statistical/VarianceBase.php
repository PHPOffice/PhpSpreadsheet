<?php

namespace PhpOffice\PhpSpreadsheet\Calculation\Statistical;

use PhpOffice\PhpSpreadsheet\Calculation\Functions;

abstract class VarianceBase
{
    protected static function datatypeAdjustmentAllowStrings(int|float|string|bool $value): int|float
    {
        if (is_bool($value)) {
            return (int) $value;
        } elseif (is_string($value)) {
            return 0;
        }

        return $value;
    }

    protected static function datatypeAdjustmentBooleans(mixed $value): mixed
    {
        if (is_bool($value) && (Functions::getCompatibilityMode() == Functions::COMPATIBILITY_OPENOFFICE)) {
            return (int) $value;
        }

        return $value;
    }

    /**
     * The sum of the squared deviations of the values from their mean.
     *
     * It is computed from the mean, not as n * sum(x^2) - sum(x)^2, which cancels out
     * every significant digit when the values share a large offset
     * (VAR(1000000001, 1000000002, 1000000003) gave 0 instead of 1).
     * The second sum corrects for the rounding error of the mean.
     *
     * @param non-empty-array<float|int> $values
     */
    protected static function sumOfSquaredDeviations(array $values): float
    {
        $count = count($values);
        $mean = array_sum($values) / $count;
        $squares = 0.0;
        $deviations = 0.0;
        foreach ($values as $value) {
            $deviation = $value - $mean;
            $squares += $deviation * $deviation;
            $deviations += $deviation;
        }

        return $squares - $deviations * $deviations / $count;
    }
}
