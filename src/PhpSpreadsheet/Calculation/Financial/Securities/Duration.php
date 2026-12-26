<?php

namespace PhpOffice\PhpSpreadsheet\Calculation\Financial\Securities;

use PhpOffice\PhpSpreadsheet\Calculation\Exception;
use PhpOffice\PhpSpreadsheet\Calculation\Financial\Constants as FinancialConstants;
use PhpOffice\PhpSpreadsheet\Calculation\Financial\Coupons;
use PhpOffice\PhpSpreadsheet\Calculation\Functions;
use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;

class Duration
{
    /**
     * DURATION.
     *
     * Returns the Macaulay duration, in years, of a security with a par value of $100 that pays periodic interest.
     * It is the average time until the payments, weighted by their present value.
     *
     * @param mixed $settlement The security's settlement date.
     *                              The security settlement date is the date after the issue date when the security
     *                              is traded to the buyer.
     * @param mixed $maturity The security's maturity date.
     *                            The maturity date is the date when the security expires.
     * @param mixed $coupon The security's annual coupon rate
     * @param mixed $yield The security's annual yield
     * @param mixed $frequency The number of coupon payments per year.
     *                             For annual payments, frequency = 1;
     *                             for semiannual, frequency = 2;
     *                             for quarterly, frequency = 4.
     * @param mixed $basis The type of day count to use.
     *                         0 or omitted    US (NASD) 30/360
     *                         1               Actual/actual
     *                         2               Actual/360
     *                         3               Actual/365
     *                         4               European 30/360
     *
     * @return float|string Result, or a string containing an error
     */
    public static function macaulay(
        mixed $settlement,
        mixed $maturity,
        mixed $coupon,
        mixed $yield,
        mixed $frequency,
        mixed $basis = FinancialConstants::BASIS_DAYS_PER_YEAR_NASD
    ): string|float {
        return self::calculate($settlement, $maturity, $coupon, $yield, $frequency, $basis, false);
    }

    /**
     * MDURATION.
     *
     * Returns the modified duration of a security with a par value of $100 that pays periodic interest.
     * It is the Macaulay duration divided by the growth per coupon period, and gives the relative change in price
     * for a change in yield.
     *
     * @param mixed $settlement The security's settlement date.
     *                              The security settlement date is the date after the issue date when the security
     *                              is traded to the buyer.
     * @param mixed $maturity The security's maturity date.
     *                            The maturity date is the date when the security expires.
     * @param mixed $coupon The security's annual coupon rate
     * @param mixed $yield The security's annual yield
     * @param mixed $frequency The number of coupon payments per year.
     *                             For annual payments, frequency = 1;
     *                             for semiannual, frequency = 2;
     *                             for quarterly, frequency = 4.
     * @param mixed $basis The type of day count to use.
     *                         0 or omitted    US (NASD) 30/360
     *                         1               Actual/actual
     *                         2               Actual/360
     *                         3               Actual/365
     *                         4               European 30/360
     *
     * @return float|string Result, or a string containing an error
     */
    public static function modified(
        mixed $settlement,
        mixed $maturity,
        mixed $coupon,
        mixed $yield,
        mixed $frequency,
        mixed $basis = FinancialConstants::BASIS_DAYS_PER_YEAR_NASD
    ): string|float {
        return self::calculate($settlement, $maturity, $coupon, $yield, $frequency, $basis, true);
    }

    private static function calculate(
        mixed $settlement,
        mixed $maturity,
        mixed $coupon,
        mixed $yield,
        mixed $frequency,
        mixed $basis,
        bool $modified
    ): string|float {
        $settlement = Functions::flattenSingleValue($settlement);
        $maturity = Functions::flattenSingleValue($maturity);
        $coupon = Functions::flattenSingleValue($coupon);
        $yield = Functions::flattenSingleValue($yield);
        $frequency = Functions::flattenSingleValue($frequency);
        $basis = Functions::flattenSingleValue($basis) ?? FinancialConstants::BASIS_DAYS_PER_YEAR_NASD;

        try {
            $settlement = floor(SecurityValidations::validateSettlementDate($settlement));
            $maturity = floor(SecurityValidations::validateMaturityDate($maturity));
            SecurityValidations::validateSecurityPeriod($settlement, $maturity);
            $coupon = SecurityValidations::validateRate($coupon);
            $yield = SecurityValidations::validateYield($yield);
            $frequency = SecurityValidations::validateFrequency($frequency);
            $basis = SecurityValidations::validateBasis($basis);
        } catch (Exception $e) {
            return $e->getMessage();
        }

        $periodsToNextCoupon = (float) Coupons::COUPDAYSNC($settlement, $maturity, $frequency, $basis)
            / (float) Coupons::COUPDAYS($settlement, $maturity, $frequency, $basis);
        $couponCount = (int) Coupons::COUPNUM($settlement, $maturity, $frequency, $basis);

        $payment = 100 * $coupon / $frequency;
        $growth = 1 + $yield / $frequency;
        // All payments are discounted to the next coupon date, which does not change their relative weights
        $presentValue = 0.0;
        $weightedPeriods = 0.0;
        for ($k = 0; $k < $couponCount; ++$k) {
            $discounted = ($k === $couponCount - 1 ? $payment + 100 : $payment) / $growth ** $k;
            $presentValue += $discounted;
            $weightedPeriods += ($k + $periodsToNextCoupon) * $discounted;
        }
        if ($presentValue <= 0.0) {
            return ExcelError::NAN();
        }
        $duration = $weightedPeriods / $presentValue / $frequency;

        return $modified ? $duration / $growth : $duration;
    }
}
