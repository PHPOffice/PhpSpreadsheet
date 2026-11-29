<?php

namespace PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class FractionFormatter extends BaseFormatter
{
    /** @param null|bool|float|int|string $value  value to be formatted */
    public static function format(mixed $value, string $format): string
    {
        // A 0 placeholder for the last digit of the numerator shows a numerator of 0
        $showZeroNumerator = str_contains($format, '0/');
        // It's a dirty hack; but replace # and 0 digit placeholders with ?
        $format = (string) preg_replace('/[#0]+\//', '?/', $format);
        $format = (string) preg_replace('/\/[#0]+/', '/?', $format);
        $format = self::stripQuotes($format);
        $value = (float) $value;
        $absValue = abs($value);

        $sign = ($value < 0.0) ? '-' : '';

        $integerPart = floor($absValue);

        preg_match('/(#?.*\?)\/(\?+|\d+)/', $format, $matches);
        $formatIntegerPart = $matches[1] ?? '0';
        $denominatorPart = $matches[2] ?? '?';
        $fixedDivisor = is_numeric($denominatorPart) ? (int) $denominatorPart : null;
        $isVulgar = !str_contains($formatIntegerPart, '0')
            && !str_contains($formatIntegerPart, '#')
            && !str_starts_with($formatIntegerPart, '? ?');

        $fraction = $absValue - $integerPart;
        if ($fraction === 0.0) {
            // An integer is written as a fraction when the format has no integer part,
            // or when the numerator shows 0; otherwise the fraction is left out
            if (!$isVulgar && !$showZeroNumerator) {
                return "{$sign}{$integerPart}";
            }
            $adjustedDecimalPart = 0;
            $adjustedDecimalDivisor = $fixedDivisor ?? 1;
        } elseif ($fixedDivisor !== null) {
            $adjustedDecimalPart = (int) round($fraction * $fixedDivisor, 0);
            $adjustedDecimalDivisor = $fixedDivisor;
        } else {
            $maxDenominator = (int) min(PHP_INT_MAX, 10 ** strlen($denominatorPart) - 1);
            [$adjustedDecimalPart, $adjustedDecimalDivisor] = self::closestFraction($fraction, $maxDenominator);
        }

        if ((str_contains($formatIntegerPart, '0'))) {
            return "{$sign}{$integerPart} {$adjustedDecimalPart}/{$adjustedDecimalDivisor}";
        } elseif ((str_contains($formatIntegerPart, '#'))) {
            if ($integerPart == 0) {
                return "{$sign}{$adjustedDecimalPart}/{$adjustedDecimalDivisor}";
            }

            return "{$sign}{$integerPart} {$adjustedDecimalPart}/{$adjustedDecimalDivisor}";
        } elseif ((str_starts_with($formatIntegerPart, '? ?'))) {
            if ($integerPart == 0) {
                $integerPart = '';
            }

            return "{$sign}{$integerPart} {$adjustedDecimalPart}/{$adjustedDecimalDivisor}";
        }

        $adjustedDecimalPart += $integerPart * $adjustedDecimalDivisor;

        return "{$sign}{$adjustedDecimalPart}/{$adjustedDecimalDivisor}";
    }

    /** @return array{int, int} */
    private static function closestFraction(float $fraction, int $maxDenominator): array
    {
        $p0 = 0;
        $q0 = 1;
        $p1 = 1;
        $q1 = 0;
        $numerator = $fraction;
        $denominator = 1.0;

        for ($i = 0; $i < 64; ++$i) {
            $coefficient = (int) floor($numerator / $denominator);
            $nextDenominator = $q0 + $coefficient * $q1;
            if ($nextDenominator > $maxDenominator) {
                break;
            }

            [$p0, $q0, $p1, $q1] = [$p1, $q1, $p0 + $coefficient * $p1, $nextDenominator];
            [$numerator, $denominator] = [$denominator, $numerator - $coefficient * $denominator];
            if (abs($denominator) < 1.0e-12) {
                break;
            }
        }

        if ($q1 === 0) {
            return [0, 1];
        }

        $coefficient = (int) floor(($maxDenominator - $q0) / $q1);
        $candidateNumerator = $p0 + $coefficient * $p1;
        $candidateDenominator = $q0 + $coefficient * $q1;
        $candidateError = abs($fraction - $candidateNumerator / $candidateDenominator);
        $convergentError = abs($fraction - $p1 / $q1);

        if ($candidateError <= $convergentError) {
            return [$candidateNumerator, $candidateDenominator];
        }

        return [$p1, $q1];
    }
}
