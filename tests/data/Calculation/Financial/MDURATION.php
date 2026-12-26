<?php

declare(strict_types=1);

// Result, Settlement, Maturity, Coupon, Yield, Frequency, Basis

return [
    'Excel documentation example' => [
        5.735669813918836,
        '1-Jan-2008', '1-Jan-2016', 0.08, 0.09, 2, 1,
    ],
    'US 30/360' => [
        7.158343274375381,
        '20-Jul-2018', '10-Apr-2030', 0.08, 0.09, 2, 0,
    ],
    'basis omitted' => [
        7.158343274375381,
        '20-Jul-2018', '10-Apr-2030', 0.08, 0.09, 2,
    ],
    'basis empty' => [
        7.158343274375381,
        '20-Jul-2018', '10-Apr-2030', 0.08, 0.09, 2, null,
    ],
    'actual/actual' => [
        7.160086330475642,
        '20-Jul-2018', '10-Apr-2030', 0.08, 0.09, 2, 1,
    ],
    'actual/360' => [
        7.163659595481176,
        '20-Jul-2018', '10-Apr-2030', 0.08, 0.09, 2, 2,
    ],
    'actual/365' => [
        7.16067371650395,
        '20-Jul-2018', '10-Apr-2030', 0.08, 0.09, 2, 3,
    ],
    'European 30/360' => [
        7.158343274375381,
        '20-Jul-2018', '10-Apr-2030', 0.08, 0.09, 2, 4,
    ],
    'annual' => [
        7.069637881434563,
        '20-Jul-2018', '10-Apr-2030', 0.08, 0.09, 1, 0,
    ],
    'quarterly' => [
        7.359606028576679,
        '20-Jul-2018', '10-Apr-2030', 0.08, 0.09, 4, 0,
    ],
    'no coupon' => [
        11.217437533227008,
        '20-Jul-2018', '10-Apr-2030', 0, 0.09, 2, 0,
    ],
    'yield of 0' => [
        8.905895691609977,
        '20-Jul-2018', '10-Apr-2030', 0.08, 0, 2, 0,
    ],
    'one coupon left' => [
        0.2126528442317916,
        '20-Jul-2018', '10-Oct-2018', 0.08, 0.09, 2, 0,
    ],
    'present value too small for a float' => [
        '#NUM!',
        '20-Jul-2018', '10-Apr-9998', 0, 5, 4, 0,
    ],
    'invalid settlement' => [
        '#VALUE!',
        'xyz', '10-Apr-2030', 0.08, 0.09, 2, 0,
    ],
    'invalid maturity' => [
        '#VALUE!',
        '20-Jul-2018', 'xyz', 0.08, 0.09, 2, 0,
    ],
    'invalid coupon' => [
        '#VALUE!',
        '20-Jul-2018', '10-Apr-2030', 'xyz', 0.09, 2, 0,
    ],
    'invalid yield' => [
        '#VALUE!',
        '20-Jul-2018', '10-Apr-2030', 0.08, 'xyz', 2, 0,
    ],
    'invalid frequency' => [
        '#VALUE!',
        '20-Jul-2018', '10-Apr-2030', 0.08, 0.09, 'xyz', 0,
    ],
    'invalid basis' => [
        '#VALUE!',
        '20-Jul-2018', '10-Apr-2030', 0.08, 0.09, 2, 'xyz',
    ],
    'settlement equals maturity' => [
        '#NUM!',
        '10-Apr-2030', '10-Apr-2030', 0.08, 0.09, 2, 0,
    ],
    'settlement after maturity' => [
        '#NUM!',
        '10-Apr-2030', '20-Jul-2018', 0.08, 0.09, 2, 0,
    ],
    'negative coupon' => [
        '#NUM!',
        '20-Jul-2018', '10-Apr-2030', -0.01, 0.09, 2, 0,
    ],
    'negative yield' => [
        '#NUM!',
        '20-Jul-2018', '10-Apr-2030', 0.08, -0.01, 2, 0,
    ],
    'frequency of 3' => [
        '#NUM!',
        '20-Jul-2018', '10-Apr-2030', 0.08, 0.09, 3, 0,
    ],
    'negative basis' => [
        '#NUM!',
        '20-Jul-2018', '10-Apr-2030', 0.08, 0.09, 2, -1,
    ],
    'basis of 5' => [
        '#NUM!',
        '20-Jul-2018', '10-Apr-2030', 0.08, 0.09, 2, 5,
    ],
];
