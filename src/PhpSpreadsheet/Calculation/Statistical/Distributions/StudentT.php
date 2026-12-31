<?php

namespace PhpOffice\PhpSpreadsheet\Calculation\Statistical\Distributions;

use PhpOffice\PhpSpreadsheet\Calculation\ArrayEnabled;
use PhpOffice\PhpSpreadsheet\Calculation\Exception;
use PhpOffice\PhpSpreadsheet\Calculation\Functions;
use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;

/**
 * Some of this code is drived from Perl CPAN Statistical::Distributions.
 * Its copyright statement is:
 * Copyright 2003 Michael Kospach. All rights reserved.
 *
 * This library is free software; you can redistribute it and/or modify it under the same terms as Perl itself.
 */
class StudentT
{
    use ArrayEnabled;

    private const MAX_NEWTON_STEPS = 100;

    // With more degrees of freedom, the approximation is more precise than the distribution function
    private const MAX_DEGREES_NEWTON = 1000000;

    /**
     * TDIST.
     *
     * Returns the probability of Student's T distribution.
     *
     * @param mixed $value Float value for the distribution
     *                      Or can be an array of values
     * @param mixed $degrees Integer value for degrees of freedom
     *                      Or can be an array of values
     * @param mixed $tails Integer value for the number of tails (1 or 2)
     *                      Or can be an array of values
     *
     * @return array<mixed>|float|string The result, or a string containing an error
     *         If an array of numbers is passed as an argument, then the returned result will also be an array
     *            with the same dimensions
     */
    public static function distribution(mixed $value, mixed $degrees, mixed $tails)
    {
        return self::calcDistribution($value, $degrees, $tails, self::distribution(...));
    }

    /**
     * T.DIST.2T.
     * Returns the two-tailed Student's t distribution.
     *
     * @return array<mixed>|float|string The result, or a string containing an error
     */
    public static function tDotDistDot2T(mixed $value, mixed $degrees)
    {
        return self::calcDistribution($value, $degrees, 2, self::distribution(...));
    }

    /**
     * T.DIST.RT.
     * Returns the right-tailed Student's t distribution.
     *
     * @return array<mixed>|float|string The result, or a string containing an error
     */
    public static function tDotDistDotRT(mixed $value, mixed $degrees)
    {
        return self::calcDistribution($value, $degrees, 1, self::distribution(...));
    }

    /**
     * @return array<mixed>|float|string The result, or a string containing an error
     */
    private static function calcDistribution(mixed $value, mixed $degrees, mixed $tails, callable $callback)
    {
        if (is_array($value) || is_array($degrees) || is_array($tails)) {
            return self::evaluateArrayArguments($callback, $value, $degrees, $tails);
        }

        try {
            $value = DistributionValidations::validateFloat($value);
            $degrees = DistributionValidations::validateInt($degrees);
            $tails = DistributionValidations::validateInt($tails);
        } catch (Exception $e) {
            return $e->getMessage();
        }

        if (($value < 0) || ($degrees < 1) || ($tails < 1) || ($tails > 2)) {
            return ExcelError::NAN();
        }

        return self::subTProb($value, $degrees, $tails);
    }

    /**
     * Based on code from Perl CPAN Statistical::Distributions.
     */
    private static function subTProb(float $x, int $n, int $tails): float
    {
        $w = atan2($x / sqrt($n), 1);
        $z = cos($w) ** 2;
        $y = 1;

        for ($i = $n - 2; $i >= 2; $i -= 2) {
            $y = 1 + ($i - 1) / $i * $z * $y;
        }

        if ($n % 2 == 0) {
            $a = sin($w) / 2;
            $b = 0.5;
        } else {
            $a = ($n == 1) ? 0 : (sin($w) * cos($w) / M_PI);
            $b = 0.5 + $w / M_PI;
        }

        return $tails * max(0, 1 - $b - $a * $y);
    }

    /**
     * T.DIST.
     * Returns the Student's left-tailed t distribution,
     * either as a cumulative distribution function (cdf) (TRUE)
     * or as a probability density function (pdf) (FALSE),
     * where TRUE/FALSE are the value of $cumulative parameter.
     *
     * "True" algoritm adapted from java.
     * org.apache.commons.math3.distribution.TDistribution.
     * "False" algorithm comes from:
     * https://statproofbook.github.io/P/t-pdf.html
     *
     * @param mixed $cumulative Expecting bool. See above for explanation.
     *
     * @return array<mixed>|float|string The result, or a string containing an error
     */
    public static function tDotDist(mixed $value, mixed $degrees, mixed $cumulative)
    {
        if (is_array($value) || is_array($degrees) || is_array($cumulative)) {
            return self::evaluateArrayArguments(self::tDotDist(...), $value, $degrees, $cumulative);
        }

        try {
            $value = DistributionValidations::validateFloat($value);
            $degrees = DistributionValidations::validateInt($degrees);
            $cumulative = DistributionValidations::validateBool($cumulative);
        } catch (Exception $e) {
            return $e->getMessage();
        }

        /** @var int $degrees */
        if (($degrees < 1)) {
            return ExcelError::NAN();
        }
        /** @var float $value */
        if (!$cumulative) {
            return self::tDotDistFalse($value, $degrees);
        }

        $f16 = $degrees / ($degrees + $value * $value);
        $g16 = 0.5 * $degrees;
        $h16 = 0.5;
        $result = Beta::distribution($f16, $g16, $h16);
        if (is_numeric($result)) {
            $result = ($value < 0) ? (0.5 * $result) : (1 - 0.5 * $result);
        }

        return $result;
    }

    private static function tDotDistFalse(float $value, int $degrees): float|string
    {
        $result = $k15 = Gamma::gamma(($degrees + 1) / 2);
        if (is_numeric($k15)) {
            $result = $k16 = Gamma::gamma($degrees / 2);
            if (is_numeric($k16)) {
                $k17 = sqrt(M_PI * $degrees);
                $k18 = $k15 / ($k16 * $k17);
                $k19 = $value * $value / $degrees + 1;
                $k20 = -($degrees + 1) / 2;
                $k21 = $k19 ** $k20;
                $result = $k18 * $k21;
            }
        }

        /** @var float|string $result */
        return $result;
    }

    /**
     * T.TEST and TTEST.
     *
     * Returns the probability associated with a Student's t-test, whether two samples are likely
     * to have come from two populations with the same mean.
     *
     * @param mixed $array1 The first data set
     * @param mixed $array2 The second data set
     * @param mixed $tails 1 for a one-tailed distribution, 2 for a two-tailed distribution
     * @param mixed $type 1 for a paired test, 2 for two samples with equal variance,
     *                      3 for two samples with unequal variance
     */
    public static function test(mixed $array1, mixed $array2, mixed $tails, mixed $type): float|string
    {
        $array1 = Functions::flattenArray($array1);
        $array2 = Functions::flattenArray($array2);

        try {
            $tails = DistributionValidations::validateInt(Functions::flattenSingleValue($tails));
            $type = DistributionValidations::validateInt(Functions::flattenSingleValue($type));
        } catch (Exception $e) {
            return $e->getMessage();
        }

        if (($tails !== 1 && $tails !== 2) || $type < 1 || $type > 3) {
            return ExcelError::NAN();
        }

        if ($type === 1) {
            // a paired test needs the same number of data points in both data sets
            if (count($array1) !== count($array2)) {
                return ExcelError::NA();
            }
            $differences = [];
            foreach (array_map(null, array_values($array1), array_values($array2)) as [$value1, $value2]) {
                if ((is_int($value1) || is_float($value1)) && (is_int($value2) || is_float($value2))) {
                    $differences[] = $value1 - $value2;
                }
            }
            $count = count($differences);
            if ($count < 2) {
                return ExcelError::DIV0();
            }
            $standardError = sqrt(self::sampleVariance($differences) / $count);
            $difference = array_sum($differences) / $count;
            $degrees = $count - 1.0;
        } else {
            $values1 = array_values(array_filter($array1, fn ($value): bool => is_int($value) || is_float($value)));
            $values2 = array_values(array_filter($array2, fn ($value): bool => is_int($value) || is_float($value)));
            $count1 = count($values1);
            $count2 = count($values2);
            if ($count1 < 2 || $count2 < 2) {
                return ExcelError::DIV0();
            }
            /** @var float[] $values1 */
            /** @var float[] $values2 */
            $variance1 = self::sampleVariance($values1);
            $variance2 = self::sampleVariance($values2);
            $difference = array_sum($values1) / $count1 - array_sum($values2) / $count2;
            if ($type === 2) {
                $degrees = $count1 + $count2 - 2.0;
                $pooled = (($count1 - 1) * $variance1 + ($count2 - 1) * $variance2) / $degrees;
                $standardError = sqrt($pooled * (1 / $count1 + 1 / $count2));
            } else {
                // Welch's test, with the Welch-Satterthwaite degrees of freedom, which need not be an integer
                $term1 = $variance1 / $count1;
                $term2 = $variance2 / $count2;
                $standardError = sqrt($term1 + $term2);
                $degrees = $standardError > 0.0
                    ? ($term1 + $term2) ** 2 / ($term1 ** 2 / ($count1 - 1) + $term2 ** 2 / ($count2 - 1))
                    : 1.0;
            }
        }

        if ($standardError == 0.0) {
            return ExcelError::DIV0();
        }
        $t = abs($difference) / $standardError;

        // P(T > t) for Student's t distribution with $degrees degrees of freedom
        $oneTail = 0.5 * Beta::incompleteBeta($degrees / ($degrees + $t * $t), $degrees / 2, 0.5);

        return $tails * $oneTail;
    }

    /**
     * @param array<float|int> $values at least two values
     */
    private static function sampleVariance(array $values): float
    {
        $count = count($values);
        $mean = array_sum($values) / $count;
        $squares = 0.0;
        foreach ($values as $value) {
            $squares += ($value - $mean) ** 2;
        }

        return $squares / ($count - 1);
    }

    /**
     * TINV and T.INV.2T.
     * Returns the two-tailed inverse of the Student t distribution.
     *
     * @param mixed $probability Float probability for the function
     *                      Or can be an array of values
     * @param mixed $degrees Integer value for degrees of freedom
     *                      Or can be an array of values
     *
     * @return array<mixed>|float|string The result, or a string containing an error
     *         If an array of numbers is passed as an argument, then the returned result will also be an array
     *            with the same dimensions
     */
    public static function inverse(mixed $probability, mixed $degrees)
    {
        return self::calcInverse($probability, $degrees, 2, self::inverse(...));
    }

    /**
     * @return array<mixed>|float|string The result, or a string containing an error
     */
    private static function calcInverse(mixed $probability, mixed $degrees, int $tails, callable $callback2)
    {
        if (is_array($probability) || is_array($degrees)) {
            return self::evaluateArrayArguments($callback2, $probability, $degrees, $tails);
        }

        try {
            $probability = DistributionValidations::validateProbability($probability);
            $degrees = DistributionValidations::validateInt($degrees);
        } catch (Exception $e) {
            return $e->getMessage();
        }

        // the inverse of 0 is infinite
        if ($degrees <= 0 || $probability == 0.0) {
            return ExcelError::NAN();
        }

        $callback = fn ($value) => self::distribution($value, $degrees, $tails);

        $newtonRaphson = new NewtonRaphson($callback);

        $result = $newtonRaphson->execute($probability);
        if (is_numeric($result) && $tails === 1) {
            $result = -$result; // @codeCoverageIgnore
        }

        return $result;
    }

    /**
     * T.INV.
     * Returns the left-tailed inverse of the Student's t distribution.
     *
     * Based on code from Perl CPAN Statistical::Distributions.
     *
     * @return array<mixed>|float|string The result, or a string containing an error
     */
    public static function tDotInv(mixed $probability, mixed $degrees)
    {
        if (is_array($probability) || is_array($degrees)) {
            return self::evaluateArrayArguments(self::tDotInv(...), $probability, $degrees);
        }

        try {
            $probability = DistributionValidations::validateProbability($probability);
            $degrees = DistributionValidations::validateInt($degrees);
        } catch (Exception $e) {
            return $e->getMessage();
        }

        // the inverse of 0 and 1 is infinite
        if ($degrees < 1 || $probability == 0.0 || $probability == 1.0) {
            return ExcelError::NAN();
        }
        if ($probability == 0.5) {
            return 0.0;
        }

        // Work with the smaller tail, which keeps the precision of small probabilities
        $tail = min($probability, 1.0 - $probability);
        $result = self::inverseRightTail($tail, $degrees);

        return ($probability < 0.5) ? -$result : $result;
    }

    /**
     * The value which a Student-T variable exceeds with probability $p, for 0 < $p < 0.5.
     */
    private static function inverseRightTail(float $p, int $n): float
    {
        if ($n === 1) {
            return 1 / tan(M_PI * $p);
        }
        if ($n === 2) {
            return (1 - 2 * $p) / sqrt(2 * $p * (1 - $p));
        }

        $u = -(float) StandardNormal::inverse($p);
        $u2 = $u ** 2;

        $a = ($u2 + 1) / 4;
        $b = ((5 * $u2 + 16) * $u2 + 3) / 96;
        $c = (((3 * $u2 + 19) * $u2 + 17) * $u2 - 15) / 384;
        $d = ((((79 * $u2 + 776) * $u2 + 1482) * $u2 - 1920) * $u2 - 945) / 92160;
        $e = (((((27 * $u2 + 339) * $u2 + 930) * $u2 - 1782) * $u2 - 765) * $u2 + 17955) / 368640;

        $x = $u * (1 + ($a + ($b + ($c + ($d + $e / $n) / $n) / $n) / $n) / $n);

        if ($n > self::MAX_DEGREES_NEWTON) {
            return $x;
        }

        // The approximation is poor for few degrees of freedom, so refine it with Newton's method
        $logDensity0 = Gamma::logGamma(($n + 1) / 2) - Gamma::logGamma($n / 2) - log(M_PI * $n) / 2;
        // Leaving out the 1 in the density, (1 + x^2 / n) ^ (-(n + 1) / 2), gives an upper bound
        $max = exp(($logDensity0 + ($n - 1) / 2 * log($n) - log($p)) / $n);
        $x = min($x, $max);
        for ($i = 0; $i < self::MAX_NEWTON_STEPS; ++$i) {
            $square = $x * $x;
            $density = exp($logDensity0 - ($n + 1) / 2 * log(1 + $square / $n));
            if ($density == 0.0) {
                break;
            }
            if ($p > 0.25) {
                // Near the center, the area between 0 and $x is more precise than the tail
                $center = 0.5 * Beta::incompleteBeta($square / ($n + $square), 0.5, $n / 2);
                $new = $x + (0.5 - $p - $center) / $density;
            } else {
                // On a logarithmic scale, the tail is almost a straight line
                $tail = 0.5 * Beta::incompleteBeta($n / ($n + $square), $n / 2, 0.5);
                $new = min($max, $x * exp(log($tail / $p) * $tail / ($x * $density)));
            }
            $delta = $new - $x;
            $x = $new;
            if (abs($delta) <= 1.0e-14 * $x) {
                break;
            }
        }

        return $x;
    }
}
