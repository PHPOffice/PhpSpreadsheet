<?php

declare(strict_types=1);

return [
    [
        0.706399436132,
        3, 8, 0.35, true,
    ],
    [
        0.2785857790625,
        3, 8, 0.35, false,
    ],
    [
        0.538748204875,
        50, 125, 0.4, true,
    ],
    [
        0.278585779062,
        3, 8, 0.35, false,
    ],
    [
        0.205078125,
        6, 10, 0.5, false,
    ],
    [
        1.36554E-17,
        10, 100, 0.5, false,
    ],
    [
        0.079589237387,
        50, 100, 0.5, false,
    ],
    [
        0.0008638556657,
        65, 100, 0.5, false,
    ],
    [
        1.53165E-17,
        10, 100, 0.5, true,
    ],
    [
        0.539794618694,
        50, 100, 0.5, true,
    ],
    [
        0.999105034804,
        65, 100, 0.5, true,
    ],
    [
        '#VALUE!',
        'NAN', 100, 0.5, true,
    ],
    [
        '#VALUE!',
        65, 'NAN', 0.5, true,
    ],
    [
        '#VALUE!',
        65, 100, 'NAN', true,
    ],
    [
        '#VALUE!',
        65, 100, 0.5, 'NAN',
    ],
    [
        '#NUM!',
        -5, 100, 0.5, true,
    ],
    [
        '#NUM!',
        105, 100, 0.5, true,
    ],
    [
        '#NUM!',
        65, 100, -0.5, true,
    ],
    [
        '#NUM!',
        65, 100, 1.5, true,
    ],
    'more than 170 trials' => [
        0.36806348825922325,
        1, 1000, 0.001, false,
    ],
    'more than 170 trials cumulative' => [
        0.7357589130301873,
        1, 1000, 0.001, true,
    ],
    'more than 170 trials high probability' => [
        0.36806348825922325,
        999, 1000, 0.999, false,
    ],
    'more than 170 trials high probability cumulative' => [
        0.6323045752290363,
        999, 1000, 0.999, true,
    ],
    'coefficient beyond the float range' => [
        0.01606323698286887,
        500, 1030, 0.5, false,
    ],
    'coefficient beyond the float range cumulative' => [
        0.1831056088999592,
        500, 1030, 0.5, true,
    ],
    'more than 170 trials, probability 1' => [
        1.0,
        300, 300, 1, false,
    ],
    'more than 170 trials, probability 0' => [
        1.0,
        0, 300, 0, true,
    ],
    'more than 10000 successes' => [
        0.004606550271538935,
        15000, 30000, 0.5, false,
    ],
];
