<?php

namespace PhpOffice\PhpSpreadsheet\Calculation\DateTimeExcel;

use DateTime;
use PhpOffice\PhpSpreadsheet\Calculation\ArrayEnabled;
use PhpOffice\PhpSpreadsheet\Calculation\Exception;
use PhpOffice\PhpSpreadsheet\Calculation\Functions;
use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;

class WorkDay
{
    use ArrayEnabled;

    /**
     * WORKDAY.
     *
     * Returns the date that is the indicated number of working days before or after a date (the
     * starting date). Working days exclude weekends and any dates identified as holidays.
     * Use WORKDAY to exclude weekends or holidays when you calculate invoice due dates, expected
     * delivery times, or the number of days of work performed.
     *
     * Excel Function:
     *        WORKDAY(startDate,endDays[,holidays[,holiday[,...]]])
     *
     * @param array<mixed>|mixed $startDate Excel date serial value (float), PHP date timestamp (integer),
     *                                        PHP DateTime object, or a standard date string
     *                         Or can be an array of date values
     * @param null|array<mixed>|int $endDays The number of nonweekend and nonholiday days before or after
     *                                        startDate. A positive value for days yields a future date; a
     *                                        negative value yields a past date.
     *                         Or can be an array of int values
     * @param null|mixed $dateArgs An array of dates (such as holidays) to exclude from the calculation
     *
     * @return array<mixed>|DateTime|float|int|string Excel date/time serial value, PHP date/time serial value or PHP date/time object,
     *                        depending on the value of the ReturnDateType flag
     *         If an array of values is passed for the $startDate or $endDays,arguments, then the returned result
     *            will also be an array with matching dimensions
     */
    public static function date(mixed $startDate, null|array|int|string $endDays, mixed ...$dateArgs): array|float|int|DateTime|string
    {
        if (is_array($startDate) || is_array($endDays)) {
            return self::evaluateArrayArgumentsSubset(
                [self::class, __FUNCTION__],
                2,
                $startDate,
                $endDays,
                ...$dateArgs
            );
        }

        //    Retrieve the mandatory start date and days that are referenced in the function definition
        try {
            $startDate = Helpers::getDateValue($startDate);
            $endDays = Helpers::validateNumericNull($endDays);
            $holidayArray = array_map([Helpers::class, 'getDateValue'], Functions::flattenArray($dateArgs));
        } catch (Exception $e) {
            return $e->getMessage();
        }

        $startDate = (float) floor($startDate);
        $endDays = (int) floor($endDays);
        //    If endDays is 0, we always return startDate
        if ($endDays == 0) {
            return $startDate;
        }
        if ($endDays < 0) {
            return self::decrementing($startDate, $endDays, $holidayArray);
        }

        return self::incrementing($startDate, $endDays, $holidayArray);
    }

    /**
     * WORKDAY.INTL.
     *
     * Returns the date that is the indicated number of working days before or after a date (the
     * starting date), like WORKDAY, with the weekend days given by the weekend argument instead of
     * always Saturday and Sunday.
     *
     * Excel Function:
     *        WORKDAY.INTL(startDate,days[,weekend[,holidays]])
     *
     * @param array<mixed>|mixed $startDate Excel date serial value (float), PHP date timestamp (integer),
     *                                        PHP DateTime object, or a standard date string
     *                         Or can be an array of date values
     * @param array<mixed>|mixed $days The number of workdays before or after startDate, truncated to an integer.
     *                                        A positive value yields a future date; a negative value yields a past date.
     *                         Or can be an array of numbers
     * @param mixed $weekend A weekend number (1 to 7 or 11 to 17), or a string of 7 characters, starting with
     *                                        Monday, where 1 is a weekend day and 0 a workday
     * @param mixed $holidays A date or an array of dates to exclude from the calculation
     *
     * @return array<mixed>|DateTime|float|int|string Excel date/time serial value, PHP date/time serial value or PHP date/time object,
     *                        depending on the value of the ReturnDateType flag
     *         If an array of values is passed for the $startDate or $days arguments, then the returned result
     *            will also be an array with matching dimensions
     */
    public static function dateIntl(mixed $startDate, mixed $days, mixed $weekend = 1, mixed $holidays = []): array|float|int|DateTime|string
    {
        if (is_array($startDate) || is_array($days)) {
            return self::evaluateArrayArgumentsSubset(
                [self::class, __FUNCTION__],
                2,
                $startDate,
                $days,
                $weekend,
                $holidays
            );
        }

        try {
            $date = floor(Helpers::getDateValue($startDate));
            $days = (int) Helpers::validateNumericNull($days);
            $weekendDays = Helpers::getWeekendDays($weekend);
            $holidayDates = [];
            foreach (Functions::flattenArray($holidays) as $holidayDate) {
                $holidayDates[] = floor(Helpers::getDateValue($holidayDate));
            }
        } catch (Exception $e) {
            return $e->getMessage();
        }

        $workdaysPerWeek = count(array_filter($weekendDays, fn (bool $isWeekend): bool => !$isWeekend));
        if ($workdaysPerWeek === 0) {
            return ExcelError::VALUE();
        }
        $dow = self::getWeekDay($date, 2);
        // Holidays on weekend days don't change the result
        $workdayHolidays = [];
        foreach ($holidayDates as $holidayDate) {
            if (!$weekendDays[self::dayOfWeekAfter($dow, (int) ($holidayDate - $date))]) {
                $workdayHolidays[(int) $holidayDate] = true;
            }
        }

        // Each run of 7 days has the same number of workdays, so whole weeks are skipped at once,
        // and the holidays in them are added to the workdays still to go
        $step = $days < 0 ? -1 : 1;
        $remaining = abs($days);
        $weeks = intdiv(max($remaining - 1, 0), $workdaysPerWeek);
        $weeksEnd = $date + $step * 7 * $weeks;
        $remaining -= $weeks * $workdaysPerWeek;
        foreach (array_keys($workdayHolidays) as $holidayDate) {
            if ($step * ($holidayDate - $date) > 0 && $step * ($weeksEnd - $holidayDate) >= 0) {
                ++$remaining;
            }
        }

        $date = $weeksEnd;
        while ($remaining > 0) {
            $date += $step;
            $dow = self::dayOfWeekAfter($dow, $step);
            if (!$weekendDays[$dow] && !isset($workdayHolidays[(int) $date])) {
                --$remaining;
            }
        }

        if ($date < 0) {
            return ExcelError::NAN();
        }

        return Helpers::returnIn3FormatsFloat($date);
    }

    /**
     * Use incrementing logic to determine Workday.
     *
     * @param array<mixed> $holidayArray
     */
    private static function incrementing(float $startDate, int $endDays, array $holidayArray): float|int|DateTime
    {
        $originalStartDate = $startDate;
        //    Adjust the start date if it falls over a weekend
        $startDoW = self::getWeekDay($startDate, 3);
        if ($startDoW >= 5) {
            $startDate += 7 - $startDoW;
            --$endDays;
        }

        //    Add endDays
        $endDate = (float) $startDate + ((int) ($endDays / 5) * 7);
        $endDays = $endDays % 5;
        while ($endDays > 0) {
            ++$endDate;
            //    Adjust the calculated end date if it falls over a weekend
            $endDow = self::getWeekDay($endDate, 3);
            if ($endDow >= 5) {
                $endDate += 7 - $endDow;
            }
            --$endDays;
        }

        //    Test any extra holiday parameters
        if (!empty($holidayArray)) {
            $endDate = self::incrementingArray($originalStartDate, $endDate, $holidayArray);
        }

        return Helpers::returnIn3FormatsFloat($endDate);
    }

    /** @param array<mixed> $holidayArray */
    private static function incrementingArray(float $startDate, float $endDate, array $holidayArray): float
    {
        $holidayCountedArray = $holidayDates = [];
        foreach ($holidayArray as $holidayDate) {
            /** @var float $holidayDate */
            if (self::getWeekDay($holidayDate, 3) < 5) {
                $holidayDates[] = $holidayDate;
            }
        }
        sort($holidayDates, SORT_NUMERIC);
        foreach ($holidayDates as $holidayDate) {
            if (($holidayDate > $startDate) && ($holidayDate <= $endDate)) {
                if (!in_array($holidayDate, $holidayCountedArray)) {
                    ++$endDate;
                    $holidayCountedArray[] = $holidayDate;
                }
            }
            //    Adjust the calculated end date if it falls over a weekend
            $endDoW = self::getWeekDay($endDate, 3);
            if ($endDoW >= 5) {
                $endDate += 7 - $endDoW;
            }
        }

        return $endDate;
    }

    /**
     * Use decrementing logic to determine Workday.
     *
     * @param array<mixed> $holidayArray
     */
    private static function decrementing(float $startDate, int $endDays, array $holidayArray): float|int|DateTime
    {
        $originalStartDate = $startDate;
        //    Adjust the start date if it falls over a weekend
        $startDoW = self::getWeekDay($startDate, 3);
        if ($startDoW >= 5) {
            $startDate += -$startDoW + 4;
            ++$endDays;
        }

        //    Add endDays
        $endDate = (float) $startDate + ((int) ($endDays / 5) * 7);
        $endDays = $endDays % 5;
        while ($endDays < 0) {
            --$endDate;
            //    Adjust the calculated end date if it falls over a weekend
            $endDow = self::getWeekDay($endDate, 3);
            if ($endDow >= 5) {
                $endDate += 4 - $endDow;
            }
            ++$endDays;
        }

        //    Test any extra holiday parameters
        if (!empty($holidayArray)) {
            $endDate = self::decrementingArray($originalStartDate, $endDate, $holidayArray);
        }

        return Helpers::returnIn3FormatsFloat($endDate);
    }

    /** @param array<mixed> $holidayArray */
    private static function decrementingArray(float $startDate, float $endDate, array $holidayArray): float
    {
        $holidayCountedArray = $holidayDates = [];
        foreach ($holidayArray as $holidayDate) {
            /** @var float $holidayDate */
            if (self::getWeekDay($holidayDate, 3) < 5) {
                $holidayDates[] = $holidayDate;
            }
        }
        rsort($holidayDates, SORT_NUMERIC);
        foreach ($holidayDates as $holidayDate) {
            if (($holidayDate < $startDate) && ($holidayDate >= $endDate)) {
                if (!in_array($holidayDate, $holidayCountedArray)) {
                    --$endDate;
                    $holidayCountedArray[] = $holidayDate;
                }
            }
            //    Adjust the calculated end date if it falls over a weekend
            $endDoW = self::getWeekDay($endDate, 3);
            /** int $endDoW */
            if ($endDoW >= 5) {
                $endDate += -$endDoW + 4;
            }
        }

        return $endDate;
    }

    /**
     * The day of the week (1 for Monday to 7 for Sunday) that is a number of days after one, or before it if negative.
     */
    private static function dayOfWeekAfter(int $dayOfWeek, int $days): int
    {
        return (($dayOfWeek - 1 + $days) % 7 + 7) % 7 + 1;
    }

    private static function getWeekDay(float $date, int $wd): int
    {
        $result = Functions::scalar(Week::day($date, $wd));

        return is_int($result) ? $result : -1;
    }
}
