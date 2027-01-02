<?php

namespace PhpOffice\PhpSpreadsheet\Style\NumberFormat;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\Reader\Xls\Color\BIFF8;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Shared\StringHelper;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class Formatter extends BaseFormatter
{
    /**
     * Matches any @ symbol that isn't enclosed in quotes.
     */
    private const SYMBOL_AT = '/@(?=(?:[^"]*"[^"]*")*[^"]*\Z)/miu';
    private const QUOTE_REPLACEMENT = "\u{fffe}"; // invalid Unicode character

    /**
     * Matches any ; symbol that isn't enclosed in quotes, for a "section" split.
     */
    private const SECTION_SPLIT = '/;(?=(?:[^"]*"[^"]*")*[^"]*\Z)/miu';

    /**
     * Matches a section which has General, but no percent sign, outside its quoted text.
     */
    private const SECTION_WITH_GENERAL = '/^(?:[^"%]|"[^"]*")*General(?:[^"%]|"[^"]*")*$/iu';

    /**
     * Characters that have a meaning in a format, and what stands for them while they are in a quoted string.
     */
    private const LITERAL_REPLACEMENTS = [
        '.' => "\x00",
        '0' => "\x10",
        '#' => "\x11",
        '?' => "\x12",
        '%' => "\x13",
        ',' => "\x14",
        '*' => "\x15",
        '_' => "\x16",
    ];

    private static function splitFormatComparison(
        mixed $value,
        ?string $condition,
        mixed $comparisonValue,
        string $defaultCondition,
        mixed $defaultComparisonValue
    ): bool {
        if (!$condition) {
            $condition = $defaultCondition;
            $comparisonValue = $defaultComparisonValue;
        }

        return match ($condition) {
            '>' => $value > $comparisonValue,
            '<' => $value < $comparisonValue,
            '<=' => $value <= $comparisonValue,
            '<>' => $value != $comparisonValue,
            '=' => $value == $comparisonValue,
            default => $value >= $comparisonValue,
        };
    }

    /**
     * @param float|int|numeric-string $value value to be formatted
     * @param string[] $sections
     *
     * @return array{string, string, float|int|numeric-string}
     */
    private static function splitFormatForSectionSelection(array $sections, mixed $value): array
    {
        // Extract the relevant section depending on whether number is positive, negative, or zero?
        // Text not supported yet.
        // Here is how the sections apply to various values in Excel:
        //   1 section:   [POSITIVE/NEGATIVE/ZERO/TEXT]
        //   2 sections:  [POSITIVE/ZERO/TEXT] [NEGATIVE]
        //   3 sections:  [POSITIVE/TEXT] [NEGATIVE] [ZERO]
        //   4 sections:  [POSITIVE] [NEGATIVE] [ZERO] [TEXT]
        $sectionCount = count($sections);
        // Colour could be a named colour, or a numeric index entry in the colour-palette
        $color_regex = '/\[(' . implode('|', Color::NAMED_COLORS) . '|color\s*(\d+))\]/mui';
        $cond_regex = '/\[(>|>=|<|<=|=|<>)([+-]?\d+([.]\d+)?)\]/';
        $colors = ['', '', '', '', '']; //* @phpstan-ignore array.unusedOffset (unreasonably strict), array.unusedOffset (ditto)
        $conditionOperations = ['', '', '', '', '']; //* @phpstan-ignore array.unusedOffset (unreasonably strict), array.unusedOffset (ditto), array.unusedOffset (ditto)
        $conditionComparisonValues = [0, 0, 0, 0, 0]; //* @phpstan-ignore array.unusedOffset (unreasonably strict), array.unusedOffset (ditto), array.unusedOffset (ditto)
        for ($idx = 0; $idx < $sectionCount; ++$idx) {
            if (preg_match($color_regex, $sections[$idx], $matches)) {
                if (isset($matches[2])) {
                    $colors[$idx] = '#' . BIFF8::lookup((int) $matches[2] + 7)['rgb'];
                } else {
                    $colors[$idx] = $matches[0];
                }
                $sections[$idx] = (string) preg_replace($color_regex, '', $sections[$idx]);
            }
            if (preg_match($cond_regex, $sections[$idx], $matches)) {
                $conditionOperations[$idx] = $matches[1];
                $conditionComparisonValues[$idx] = $matches[2];
                $sections[$idx] = (string) preg_replace($cond_regex, '', $sections[$idx]);
            }
        }
        $color = $colors[0];
        $format = $sections[0];
        $absval = $value;
        switch ($sectionCount) {
            case 2:
                $absval = abs($value + 0);
                if (!self::splitFormatComparison($value, $conditionOperations[0], $conditionComparisonValues[0], '>=', 0)) {
                    $color = $colors[1];
                    $format = $sections[1];
                }

                break;
            case 3:
            case 4:
                $absval = abs($value + 0);
                if (!self::splitFormatComparison($value, $conditionOperations[0], $conditionComparisonValues[0], '>', 0)) {
                    if (self::splitFormatComparison($value, $conditionOperations[1], $conditionComparisonValues[1], '<', 0)) {
                        $color = $colors[1];
                        $format = $sections[1];
                    } else {
                        $color = $colors[2];
                        $format = $sections[2];
                    }
                }

                break;
        }

        return [$color, $format, $absval];
    }

    /**
     * Convert a value in a pre-defined format to a PHP string.
     *
     * @param null|array<mixed>|bool|float|int|RichText|string $value Value to format
     * @param string $format Format code: see = self::FORMAT_* for predefined values;
     *                          or can be any valid MS Excel custom format string
     * @param null|callable(string, string): string $callBack Callback function for additional formatting of string
     * @param bool $lessFloatPrecision If true, unstyled floats will be converted to a more human-friendly but less computationally accurate value
     *
     * @return string Formatted string
     */
    public static function toFormattedString($value, string $format, ?callable $callBack = null, bool $lessFloatPrecision = false): string
    {
        while (is_array($value)) {
            $value = array_shift($value);
        }
        if (is_bool($value)) {
            return $value ? Calculation::getTRUE() : Calculation::getFALSE();
        }
        // For now we do not treat strings in sections, although section 4 of a format code affects strings
        // Process a single block format code containing @ for text substitution
        $formatx = str_replace('\"', self::QUOTE_REPLACEMENT, $format);
        if (preg_match(self::SECTION_SPLIT, $format) === 0 && preg_match(self::SYMBOL_AT, $formatx) === 1) {
            if (!str_contains($format, '"') && !str_contains($format, '\\')) {
                $temp = str_replace('@', StringHelper::convertToString($value, lessFloatPrecision: $lessFloatPrecision), $format);
                if (is_callable($callBack)) {
                    $temp = $callBack($temp, $format);
                }

                return $temp;
            }
            // Convert any escaped characters to quoted strings, e.g. (\X to "X")
            $formatx = (string) preg_replace('/\\\(.)(?=(?:[^"]|"[^"]*")*$)/u', '"${1}"', $formatx);
            //escape any backslashes and dollar signs on the string, so they are not treated as references
            $value = str_replace(
                ['\\', '$', '"'],
                ['\\\\', '\$', self::QUOTE_REPLACEMENT],
                StringHelper::convertToString($value, lessFloatPrecision: $lessFloatPrecision)
            );
            $temp = preg_replace(self::SYMBOL_AT, $value, $formatx) ?? $value;
            if (is_callable($callBack)) {
                $temp = $callBack($temp, $formatx);
            }

            return str_replace(
                ['"', self::QUOTE_REPLACEMENT],
                ['', '"'],
                $temp
            );
        }

        // If we have a text value, return it "as is"
        if (!is_numeric($value)) {
            $temp = StringHelper::convertToString($value, lessFloatPrecision: $lessFloatPrecision);
            if (is_callable($callBack)) {
                $sections = preg_split(self::SECTION_SPLIT, $format) ?: [$format];
                $temp = $callBack($temp, $sections[3] ?? $sections[0]);
            }

            return $temp;
        }

        // For 'General' format code, we just pass the value although this is not entirely the way Excel does it,
        // it seems to round numbers to a total of 10 digits.
        if (($format === NumberFormat::FORMAT_GENERAL) || ($format === NumberFormat::FORMAT_TEXT)) {
            return self::formatGeneral($value, $lessFloatPrecision);
        }

        // Ignore square-$-brackets prefix in format string, like "[$-411]ge.m.d", "[$-010419]0%", etc
        $format = (string) preg_replace('/^\[\$-[^\]]*\]/', '', $format);

        // An escaped quote doesn't start or end a quoted string, unless the backslash itself is escaped
        $format = (string) preg_replace('/\\\\\\\(*SKIP)(*FAIL)|\\\"/', self::QUOTE_REPLACEMENT, $format);

        // Convert any other escaped characters to quoted strings, e.g. (\T to "T")
        $format = (string) preg_replace('/(\\\(((.)(?!((AM\/PM)|(A\/P))))|([^ ])))(?=(?:[^"]|"[^"]*")*$)/ui', '"${2}"', $format);

        // Hide any characters in quoted strings that have a meaning in a format
        $format = (string) preg_replace_callback(
            '/"[^"]*"/',
            fn (array $matches): string => strtr($matches[0], self::LITERAL_REPLACEMENTS),
            $format
        );

        // Get the sections, there can be up to four sections, separated with a semicolon (but only if not a quoted literal)
        $sections = preg_split(self::SECTION_SPLIT, $format) ?: [];

        [$colors, $format, $value] = self::splitFormatForSectionSelection($sections, $value);

        // In Excel formats, "_" is used to add spacing,
        //    The following character indicates the size of the spacing, which we can't do in HTML, so we just use a standard space
        $temp = $format;
        $format = (string) preg_replace('/_.?/ui', ' ', $temp);

        // Let's begin inspecting the format and converting the value to a formatted string
        if (
            //  Check for date/time characters (not inside quotes)
            (preg_match('/(\[\$[A-Z]*-[0-9A-F]*\])*[hmsdy](?=(?:[^"]|"[^"]*")*$)/miu', $format))
            //  Look out for Currency formats Issue 4124
            && !(preg_match('/\[\$[A-Z]{3}\]/miu', $format))
            // A date/time with a decimal time shouldn't have a digit placeholder before the decimal point
            && (preg_match('/[0\?#]\.(?![^\[]*\])/miu', $format) === 0)
        ) {
            // datetime format
            /** @var float|int */
            $temp = $value;
            $value = DateFormatter::format($temp, $format);
        } else {
            // With no digit placeholder before the decimal point, e.g. ".00", the whole part is shown as with "#.00"
            $format = (string) preg_replace('/^((?:"[^"]*"|\[[^\]]*\]|[^0#?."\[])*)\.(?=[0#?])/u', '${1}#.', $format);
            if (str_starts_with($format, '"') && str_ends_with($format, '"') && substr_count($format, '"') === 2) {
                $value = substr($format, 1, -1);
            } elseif ($format !== NumberFormat::FORMAT_GENERAL && preg_match(self::SECTION_WITH_GENERAL, $format) === 1) {
                $value = self::formatGeneralWithText(self::formatGeneral($value, $lessFloatPrecision), $format);
            } elseif (preg_match('/[0#, ]%/', $format)) {
                // % number format - avoid weird '-0' problem
                $temp = $value;
                $value = PercentageFormatter::format(0 + (float) $temp, $format);
            } else {
                $temp = $value;
                $value = NumberFormatter::format($temp, $format);
            }
        }

        $value = strtr($value, [self::QUOTE_REPLACEMENT => '"'] + array_flip(self::LITERAL_REPLACEMENTS));

        // Additional formatting provided by callback function
        if (is_callable($callBack)) {
            $value = $callBack($value, $colors);
        }

        return $value;
    }

    private static function formatGeneral(mixed $value, bool $lessFloatPrecision): string
    {
        if (is_float($value) && $lessFloatPrecision) {
            return self::adjustSeparators((string) $value);
        }

        return self::adjustSeparators(
            StringHelper::convertToString($value, lessFloatPrecision: $lessFloatPrecision)
        );
    }

    /**
     * Replace General with the formatted number, and quoted text and currency symbols with their content.
     */
    private static function formatGeneralWithText(string $number, string $format): string
    {
        return (string) preg_replace_callback(
            '/"([^"]*)"|\[\$([^\]-]*)[^\]]*\]|\*|General/iu',
            fn (array $matches): string => (strcasecmp($matches[0], NumberFormat::FORMAT_GENERAL) === 0)
                ? $number
                : ($matches[2] ?? $matches[1] ?? ''),
            $format
        );
    }
}
