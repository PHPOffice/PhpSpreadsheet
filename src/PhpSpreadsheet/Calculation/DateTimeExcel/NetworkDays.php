<?php

namespace PhpOffice\PhpSpreadsheet\Calculation\DateTimeExcel;

use PhpOffice\PhpSpreadsheet\Calculation\ArrayEnabled;
use PhpOffice\PhpSpreadsheet\Calculation\Exception;
use PhpOffice\PhpSpreadsheet\Calculation\Functions;
use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;

class NetworkDays
{
    use ArrayEnabled;

    /**
     * NETWORKDAYS.
     *
     * Returns the number of whole working days between start_date and end_date. Working days
     * exclude weekends and any dates identified in holidays.
     * Use NETWORKDAYS to calculate employee benefits that accrue based on the number of days
     * worked during a specific term.
     *
     * Excel Function:
     *        NETWORKDAYS(startDate,endDate[,holidays[,holiday[,...]]])
     *
     * @param mixed $startDate Excel date serial value (float), PHP date timestamp (integer),
     *                                            PHP DateTime object, or a standard date string
     *                         Or can be an array of date values
     * @param mixed $endDate Excel date serial value (float), PHP date timestamp (integer),
     *                                            PHP DateTime object, or a standard date string
     *                         Or can be an array of date values
     * @param mixed $dateArgs An array of dates (such as holidays) to exclude from the calculation
     *
     * @return array<mixed>|int|string Interval between the dates
     *         If an array of values is passed for the $startDate or $endDate arguments, then the returned result
     *            will also be an array with matching dimensions
     */
    public static function count(mixed $startDate, mixed $endDate, mixed ...$dateArgs): array|string|int
    {
        if (is_array($startDate) || is_array($endDate)) {
            return self::evaluateArrayArgumentsSubset(
                [self::class, __FUNCTION__],
                2,
                $startDate,
                $endDate,
                ...$dateArgs
            );
        }

        try {
            //    Retrieve the mandatory start and end date that are referenced in the function definition
            $sDate = Helpers::getDateValue($startDate);
            $eDate = Helpers::getDateValue($endDate);
            $startDate = min($sDate, $eDate);
            $endDate = max($sDate, $eDate);
            //    Get the optional days
            $dateArgs = Functions::flattenArray($dateArgs);
            //    Test any extra holiday parameters
            $holidayArray = [];
            foreach ($dateArgs as $holidayDate) {
                $holidayArray[] = Helpers::getDateValue($holidayDate);
            }
        } catch (Exception $e) {
            return $e->getMessage();
        }

        // Execute function
        if ((int) Week::day($startDate, 2) === 7) {
            // A Sunday start adds no working day. Start on the Monday after it
            // instead, otherwise a range ending on a Sunday counts 5 days too many.
            $startDate = floor($startDate) + 1;
            if ($startDate > $endDate) {
                return 0;
            }
        }
        $startDow = self::calcStartDow($startDate);
        $endDow = self::calcEndDow($endDate);
        $wholeWeekDays = (int) floor(($endDate - $startDate) / 7) * 5;
        $partWeekDays = self::calcPartWeekDays($startDow, $endDow);

        //    Test any extra holiday parameters
        $holidayCountedArray = [];
        foreach ($holidayArray as $holidayDate) {
            if (($holidayDate >= $startDate) && ($holidayDate <= $endDate)) {
                if ((Week::day($holidayDate, 2) < 6) && (!in_array($holidayDate, $holidayCountedArray))) {
                    --$partWeekDays;
                    $holidayCountedArray[] = $holidayDate;
                }
            }
        }

        return self::applySign($wholeWeekDays + $partWeekDays, $sDate, $eDate);
    }

    /**
     * NETWORKDAYS.INTL.
     *
     * Returns the number of whole working days between start_date and end_date, like NETWORKDAYS,
     * with the weekend days given by the weekend argument instead of always Saturday and Sunday.
     *
     * Excel Function:
     *        NETWORKDAYS.INTL(startDate,endDate[,weekend[,holidays]])
     *
     * @param mixed $startDate Excel date serial value (float), PHP date timestamp (integer),
     *                                            PHP DateTime object, or a standard date string
     *                         Or can be an array of date values
     * @param mixed $endDate Excel date serial value (float), PHP date timestamp (integer),
     *                                            PHP DateTime object, or a standard date string
     *                         Or can be an array of date values
     * @param mixed $weekend A weekend number (1 to 7 or 11 to 17), or a string of 7 characters, starting with
     *                                            Monday, where 1 is a weekend day and 0 a workday
     * @param mixed $holidays A date or an array of dates to exclude from the calculation
     *
     * @return array<mixed>|int|string Number of working days between the dates
     *         If an array of values is passed for the $startDate or $endDate arguments, then the returned result
     *            will also be an array with matching dimensions
     */
    public static function countIntl(mixed $startDate, mixed $endDate, mixed $weekend = 1, mixed $holidays = []): array|string|int
    {
        if (is_array($startDate) || is_array($endDate)) {
            return self::evaluateArrayArgumentsSubset(
                [self::class, __FUNCTION__],
                2,
                $startDate,
                $endDate,
                $weekend,
                $holidays
            );
        }

        try {
            $sDate = floor(Helpers::getDateValue($startDate));
            $eDate = floor(Helpers::getDateValue($endDate));
            $weekendDays = Helpers::getWeekendDays($weekend);
            $holidayDates = [];
            foreach (Functions::flattenArray($holidays) as $holidayDate) {
                $holidayDates[] = floor(Helpers::getDateValue($holidayDate));
            }
        } catch (Exception $e) {
            return $e->getMessage();
        }

        $startDate = min($sDate, $eDate);
        $endDate = max($sDate, $eDate);
        $startDow = Week::day($startDate, 2);
        // I'm not sure how $startDow could ever be non-int here,
        // but I'm not willing to skip the test, so the return remains uncovered.
        if (!is_int($startDow)) {
            return ExcelError::VALUE();
        }

        // Each run of 7 days has the same number of workdays, so only the days after the last whole week are counted one by one
        $days = (int) ($endDate - $startDate);
        $result = intdiv($days, 7) * count(array_filter($weekendDays, fn (bool $isWeekend): bool => !$isWeekend));
        for ($day = $days - $days % 7; $day <= $days; ++$day) {
            if (!$weekendDays[($startDow - 1 + $day) % 7 + 1]) {
                ++$result;
            }
        }

        foreach (array_unique($holidayDates) as $holidayDate) {
            if ($holidayDate >= $startDate && $holidayDate <= $endDate && !$weekendDays[($startDow - 1 + (int) ($holidayDate - $startDate)) % 7 + 1]) {
                --$result;
            }
        }

        return self::applySign($result, $sDate, $eDate);
    }

    private static function calcStartDow(float $startDate): int
    {
        $startDow = 6 - (int) Week::day($startDate, 2);
        // startDow < 0 applies only to Sunday, and Sunday dates
        // are adjusted before calling this method.
        //if ($startDow < 0) {
        //    $startDow = 5;
        //}

        return $startDow;
    }

    private static function calcEndDow(float $endDate): int
    {
        $endDow = (int) Week::day($endDate, 2);
        if ($endDow >= 6) {
            $endDow = 0;
        }

        return $endDow;
    }

    private static function calcPartWeekDays(int $startDow, int $endDow): int
    {
        $partWeekDays = $endDow + $startDow;
        if ($partWeekDays > 5) {
            $partWeekDays -= 5;
        }

        return $partWeekDays;
    }

    private static function applySign(int $result, float $sDate, float $eDate): int
    {
        return ($sDate > $eDate) ? -$result : $result;
    }
}
