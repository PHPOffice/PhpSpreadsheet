<?php

namespace PhpOffice\PhpSpreadsheet\Style\NumberFormat;

use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class PercentageFormatter extends BaseFormatter
{
    /** @param float|int $value */
    public static function format($value, string $format): string
    {
        if ($format === NumberFormat::FORMAT_PERCENTAGE) {
            return round((100 * $value), 0) . '%';
        }

        // Excel scales by 100 for each percent sign outside quotes.
        $percentCount = max(1, substr_count((string) preg_replace('/"[^"]*"/u', '', $format), '%'));
        $value *= 100 ** $percentCount;
        $format = self::stripQuotes($format);
        if (self::hasSeveralDigitGroups($format)) {
            return self::formatDigitGroups($value, $format);
        }

        [, $vDecimals] = explode('.', ((string) $value) . '.');
        $vDecimalCount = strlen(rtrim($vDecimals, '0'));

        $format = str_replace('%', '%%', $format);
        $wholePartSize = strlen((string) floor(abs($value)));
        $decimalPartSize = 0;
        $placeHolders = '';
        // Number of decimals
        if (preg_match('/\.([?#0]+)/u', $format, $matches)) {
            $decimalPartSize = strlen($matches[1]);
            // Trailing '#' and '?' placeholders are optional; only a trimmed
            // '?' leaves a space behind, a trimmed '#' leaves nothing.
            $vMinDecimalCount = strlen(rtrim($matches[1], '?#'));
            $decimalPartSize = min(max($vMinDecimalCount, $vDecimalCount), $decimalPartSize);
            // Rounding to the available placeholders can leave a trailing
            // zero in an optional position, e.g. 12.4999 with '0.##%'.
            while (
                $decimalPartSize > $vMinDecimalCount
                && str_ends_with(number_format(round((float) $value, $decimalPartSize), $decimalPartSize, '.', ''), '0')
            ) {
                --$decimalPartSize;
            }
            $placeHolders = str_repeat(' ', substr_count(substr($matches[1], $decimalPartSize), '?'));
        }
        // Number of digits to display before the decimal
        if (preg_match('/([#0,]+)\.?/u', $format, $matches)) {
            $firstZero = ltrim($matches[1], '#,');
            $wholePartSize = max($wholePartSize, strlen($firstZero));
        }

        $wholePartSize += $decimalPartSize + (int) ($decimalPartSize > 0);
        // Argument number (1$) so that a format with more than one digit group, e.g. "0 0%", does not need more arguments than the one value.
        // \$ is a literal dollar in the preg_replace replacement below.
        $replacement = '1\$0' . "{$wholePartSize}.{$decimalPartSize}";
        $mask = (string) preg_replace('/[#0,]+\.?[?#0,]*/ui', "%{$replacement}F{$placeHolders}", $format);

        /** @var float $valueFloat */
        $valueFloat = $value;

        return self::adjustSeparators(sprintf($mask, round($valueFloat, $decimalPartSize)));
    }

    private static function hasSeveralDigitGroups(string $format): bool
    {
        if (preg_match('/[,_*\\\]/u', $format) === 1) {
            return false;
        }
        $dot = strpos($format, '.');
        $withoutDot = $dot === false ? $format : substr($format, 0, $dot) . substr($format, $dot + 1);

        return (int) preg_match_all('/[#0?]+/u', $withoutDot) > 1 && ($dot === false || $dot > 0)
            && preg_match('/[#0?]/u', $dot === false ? $format : substr($format, 0, $dot)) === 1;
    }

    /**
     * Format with several digit groups separated by text, e.g. "0 0%".
     * Excel treats all placeholders before the first decimal point as one integer
     * part, and all after it as one decimal part, whatever text lies between them.
     * Integer digits fill the placeholders from the right, any excess going to the first;
     * decimal digits fill from the left. Later decimal points are literal text.
     *
     * @param float|int $value
     */
    private static function formatDigitGroups($value, string $format): string
    {
        $dot = strpos($format, '.');
        $intFormat = $dot === false ? $format : substr($format, 0, $dot);
        $decFormat = $dot === false ? '' : substr($format, $dot + 1);
        $intSlots = (int) preg_match_all('/[#0?]/u', $intFormat);
        $decSlots = (int) preg_match_all('/[#0?]/u', $decFormat);
        $digits = number_format(abs($value), $decSlots, '.', '');
        [$intDigits, $decDigits] = explode('.', $digits . '.');
        $intDigits = str_pad($intDigits, $intSlots, ' ', STR_PAD_LEFT);
        // The leftmost placeholder takes the digits that do not fit the others.
        $keep = $intSlots - 1;
        $head = $keep > 0 ? substr($intDigits, 0, strlen($intDigits) - $keep) : $intDigits;
        $tail = $keep > 0 ? substr($intDigits, -$keep) : '';
        $intQueue = array_merge([$head], $keep > 0 ? str_split($tail) : []);
        $decQueue = $decDigits === '' ? [] : str_split($decDigits);

        /** @param string[] $queue */
        $fill = static function (string $text, array &$queue): string {
            return (string) preg_replace_callback('/[#0?]/u', function (array $m) use (&$queue): string {
                /** @var string $digit */
                $digit = array_shift($queue) ?? '';
                if (trim($digit) === '') {
                    return $m[0] === '0' ? '0' : ($m[0] === '?' ? ' ' : '');
                }

                return $digit;
            }, $text);
        };
        $out = $fill($intFormat, $intQueue);
        if ($dot !== false) {
            $out .= '.' . $fill($decFormat, $decQueue);
        }
        if ($value < 0) {
            $out = '-' . $out;
        }

        return self::adjustSeparators($out);
    }
}
