<?php

namespace PhpOffice\PhpSpreadsheet\Style\NumberFormat;

use Composer\Pcre\Preg;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Shared\StringHelper;
use Throwable;

class DateFormatter
{
    /**
     * Stands for A or P, which have no PHP equivalent.
     */
    private const ONE_LETTER_SUFFIX = "\x02";

    /**
     * Stands for the first letter of the month, which has no PHP equivalent.
     */
    private const MONTH_FIRST_LETTER = "\x03";

    /**
     * Search/replace values to convert Excel date/time format masks to PHP format masks.
     */
    private const DATE_FORMAT_REPLACEMENTS = [
        // first remove escapes related to non-format characters
        '\\' => '',
        //    12-hour suffix
        'am/pm' => 'A',
        //    12-hour suffix with one letter
        'a/p' => self::ONE_LETTER_SUFFIX,
        //    4-digit year
        'e' => 'Y',
        'yyyy' => 'Y',
        //    2-digit year
        'yy' => 'y',
        //    first letter of month
        'mmmmm' => self::MONTH_FIRST_LETTER,
        //    full month name
        'mmmm' => 'F',
        //    short month name
        'mmm' => 'M',
        //    full day of week name
        'dddd' => 'l',
        //    short day of week name
        'ddd' => 'D',
        //    days leading zero
        'dd' => 'd',
        //    days no leading zero
        'd' => 'j',
        //    fractional seconds - no php equivalent
        '.s' => '',
    ];

    /**
     * Search/replace values to convert Excel date/time format masks hours to PHP format masks (24 hr clock).
     */
    private const DATE_FORMAT_REPLACEMENTS24 = [
        'hh' => 'H',
        'h' => 'G',
        //    month leading zero
        'mm' => 'm',
        //    month no leading zero
        'm' => 'n',
        //    seconds
        'ss' => 's',
    ];

    /**
     * Search/replace values to convert Excel date/time format masks hours to PHP format masks (12 hr clock).
     */
    private const DATE_FORMAT_REPLACEMENTS12 = [
        'hh' => 'h',
        'h' => 'g',
        //    month leading zero
        'mm' => 'm',
        //    month no leading zero
        'm' => 'n',
        //    seconds
        'ss' => 's',
    ];

    /**
     * Finds quoted literals, which are not captured, and date/time codes.
     */
    private const CODES_REGEX = '/"[^"]*"|(am\/pm|a\/p|\[(?:h+|m+|s+)\]|h+|m+|s+|d+|y+|e+)/';

    /**
     * Stands for minutes without a leading zero, which have no PHP equivalent.
     */
    private const MINUTES_NO_LEADING_ZERO = "\x01";

    private const HOURS_IN_DAY = 24;
    private const MINUTES_IN_DAY = 60 * self::HOURS_IN_DAY;
    private const SECONDS_IN_DAY = 60 * self::MINUTES_IN_DAY;
    private const INTERVAL_PRECISION = 10;
    private const INTERVAL_LEADING_ZERO = [
        '[hh]',
        '[mm]',
        '[ss]',
    ];
    private const INTERVAL_ROUND_PRECISION = [
        // hours and minutes truncate
        '[h]' => self::INTERVAL_PRECISION,
        '[hh]' => self::INTERVAL_PRECISION,
        '[m]' => self::INTERVAL_PRECISION,
        '[mm]' => self::INTERVAL_PRECISION,
        // seconds round
        '[s]' => 0,
        '[ss]' => 0,
    ];
    private const INTERVAL_MULTIPLIER = [
        '[h]' => self::HOURS_IN_DAY,
        '[hh]' => self::HOURS_IN_DAY,
        '[m]' => self::MINUTES_IN_DAY,
        '[mm]' => self::MINUTES_IN_DAY,
        '[s]' => self::SECONDS_IN_DAY,
        '[ss]' => self::SECONDS_IN_DAY,
    ];

    /** @param float|int|numeric-string $value */
    private static function tryInterval(bool &$seekingBracket, string &$block, mixed $value, string $format): void
    {
        if ($seekingBracket) {
            if (str_contains($block, $format)) {
                $hours = (string) (int) round(
                    self::INTERVAL_MULTIPLIER[$format] * $value,
                    self::INTERVAL_ROUND_PRECISION[$format]
                );
                if (strlen($hours) === 1 && in_array($format, self::INTERVAL_LEADING_ZERO, true)) {
                    $hours = "0$hours";
                }
                $block = str_replace($format, $hours, $block);
                $seekingBracket = false;
            }
        }
    }

    /**
     * m and mm are minutes if the code before them is an hour, or if the code after them is a second.
     * Otherwise, they are the month. Any literals between the codes are ignored.
     */
    private static function replaceMinutes(string $format): string
    {
        Preg::matchAllWithOffsets(self::CODES_REGEX, $format, $matches);
        $codes = [];
        foreach ($matches[1] ?? [] as [$code, $offset]) {
            if ($code !== null) {
                $codes[] = [$code, $offset];
            }
        }

        // Start at the end so that the offsets remain valid
        for ($i = count($codes) - 1; $i >= 0; --$i) {
            [$code, $offset] = $codes[$i];
            if ($code !== 'm' && $code !== 'mm') {
                continue;
            }
            $previous = ltrim($codes[$i - 1][0] ?? '', '[');
            $next = ltrim($codes[$i + 1][0] ?? '', '[');
            if (str_starts_with($previous, 'h') || str_starts_with($next, 's')) {
                $format = substr_replace($format, ($code === 'm') ? self::MINUTES_NO_LEADING_ZERO : 'i', $offset, strlen($code));
            }
        }

        return $format;
    }

    /**
     * AM/PM or A/P sets the 12-hour clock for the whole format, not only for the block it is in.
     *
     * @param string[] $blocks Non-quoted blocks have an even key
     */
    private static function is12Hour(array $blocks): bool
    {
        foreach ($blocks as $key => $block) {
            if ($key % 2 === 0 && (str_contains($block, 'am/pm') || str_contains($block, 'a/p'))) {
                return true;
            }
        }

        return false;
    }

    /** @param float|int $value value to be formatted */
    public static function format(mixed $value, string $format): string
    {
        if ($value < 0 && Preg::isMatch('/^\[?[hms]/i', $format)) {
            return '-' . self::format(-$value, $format);
        }
        // strip off first part containing e.g. [$-F800] or [$USD-409]
        // general syntax: [$<Currency string>-<language info>]
        // language info is in hexadecimal
        // strip off chinese part like [DBNum1][$-804]
        $format = Preg::replace('/^(\[DBNum\d\])*(\[\$[^\]]*\])/i', '', $format);

        // OpenOffice.org uses upper-case number formats, e.g. 'YYYY', convert to lower-case;
        //    but we don't want to change any quoted strings
        $format = Preg::replaceCallback('/(?:^|")([^"]*)(?:$|")/', self::setLowerCaseCallback(...), $format);

        $format = self::replaceMinutes($format);

        // Only process the non-quoted blocks for date format characters

        $blocks = explode('"', $format);
        $is12Hour = self::is12Hour($blocks);
        foreach ($blocks as $key => &$block) {
            if ($key % 2 == 0) {
                $block = strtr($block, self::DATE_FORMAT_REPLACEMENTS);
                if (!$is12Hour) {
                    // 24-hour time format
                    // when [h]:mm format, the [h] should replace to the hours of the value * 24
                    $seekingBracket = true;
                    self::tryInterval($seekingBracket, $block, $value, '[h]');
                    self::tryInterval($seekingBracket, $block, $value, '[hh]');
                    self::tryInterval($seekingBracket, $block, $value, '[mm]');
                    self::tryInterval($seekingBracket, $block, $value, '[m]');
                    self::tryInterval($seekingBracket, $block, $value, '[s]');
                    self::tryInterval($seekingBracket, $block, $value, '[ss]');
                    $block = strtr($block, self::DATE_FORMAT_REPLACEMENTS24);
                } else {
                    // 12-hour time format
                    $block = strtr($block, self::DATE_FORMAT_REPLACEMENTS12);
                }
            }
        }
        $format = implode('"', $blocks);

        // escape any quoted characters so that DateTime format() will render them correctly
        $format = Preg::replaceCallback('/"(.*)"/U', self::escapeQuotesCallback(...), $format);

        try {
            $dateObj = Date::excelToDateTimeObject($value);
        } catch (Throwable) {
            return StringHelper::convertToString($value);
        }
        $microseconds = (int) $dateObj->format('u');
        if (str_contains($format, ':s.000')) {
            $milliseconds = (int) round($microseconds / 1000.0);
            if ($milliseconds === 1000) {
                $milliseconds = 0;
                $dateObj->modify('+1 second');
            }
            $dateObj->modify("-$microseconds microseconds");
            $format = str_replace(':s.000', ':s.' . sprintf('%03d', $milliseconds), $format);
        } elseif (str_contains($format, ':s.00')) {
            $centiseconds = (int) round($microseconds / 10000.0);
            if ($centiseconds === 100) {
                $centiseconds = 0;
                $dateObj->modify('+1 second');
            }
            $dateObj->modify("-$microseconds microseconds");
            $format = str_replace(':s.00', ':s.' . sprintf('%02d', $centiseconds), $format);
        } elseif (str_contains($format, ':s.0')) {
            $deciseconds = (int) round($microseconds / 100000.0);
            if ($deciseconds === 10) {
                $deciseconds = 0;
                $dateObj->modify('+1 second');
            }
            $dateObj->modify("-$microseconds microseconds");
            $format = str_replace(':s.0', ':s.' . sprintf('%1d', $deciseconds), $format);
        } else { // no fractional second
            if ($microseconds >= 500000) {
                $dateObj->modify('+1 second');
            }
            $dateObj->modify("-$microseconds microseconds");
        }

        $format = str_replace(self::MINUTES_NO_LEADING_ZERO, (string) (int) $dateObj->format('i'), $format);
        $format = str_replace(self::ONE_LETTER_SUFFIX, '\\' . $dateObj->format('A')[0], $format);
        $format = str_replace(self::MONTH_FIRST_LETTER, '\\' . $dateObj->format('F')[0], $format);

        return $dateObj->format($format);
    }

    /** @param array<?string> $matches */
    private static function setLowercaseCallback(array $matches): string
    {
        /** @var string[] $matches */
        return mb_strtolower($matches[0]);
    }

    /** @param array<?string> $matches */
    private static function escapeQuotesCallback(array $matches): string
    {
        /** @var string[] $matches */
        return '\\' . implode('\\', mb_str_split($matches[1], 1, 'UTF-8'));
    }
}
