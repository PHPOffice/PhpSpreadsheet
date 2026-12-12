<?php

declare(strict_types=1);

// array1, array2, tails, type, Result

return [
    'Microsoft example, paired' => [
        0.196015784925282,
        [3, 4, 5, 8, 9, 1, 2, 4, 5],
        [6, 19, 3, 2, 14, 4, 5, 17, 1],
        2,
        1,
    ],
    'two samples, equal variance' => [
        0.191995886760396,
        [3, 4, 5, 8, 9, 1, 2, 4, 5],
        [6, 19, 3, 2, 14, 4, 5, 17, 1],
        2,
        2,
    ],
    'two samples, unequal variance' => [
        0.202293923368678,
        [3, 4, 5, 8, 9, 1, 2, 4, 5],
        [6, 19, 3, 2, 14, 4, 5, 17, 1],
        2,
        3,
    ],
    'OpenFormula paired one-tailed' => [
        0.042720618486548,
        [1, 2, 4, 8, 16],
        [32, 64, 128, 256, 512],
        1,
        1,
    ],
    'OpenFormula paired two-tailed' => [
        0.085441236973096,
        [1, 2, 4, 8, 16],
        [32, 64, 128, 256, 512],
        2,
        1,
    ],
    'OpenFormula equal variance' => [
        0.029454497164340,
        [1, 2, 4, 8, 16],
        [32, 64, 128, 256, 512],
        1,
        2,
    ],
    'OpenFormula unequal variance, degrees of freedom not an integer' => [
        0.046212552784738,
        [1, 2, 4, 8, 16],
        [32, 64, 128, 256, 512],
        1,
        3,
    ],
    'unequal variance, samples of different sizes' => [
        0.043297101129536,
        [1, 2, 4, 8, 16],
        [32, 64, 128, 256, 512, 1024],
        1,
        3,
    ],
    'tails and type are truncated' => [
        0.196015784925282,
        [3, 4, 5, 8, 9, 1, 2, 4, 5],
        [6, 19, 3, 2, 14, 4, 5, 17, 1],
        2.9,
        1.5,
    ],
    'paired with different numbers of data points' => [
        '#N/A',
        [1, 2, 4, 8, 16],
        [32, 64, 128, 256, 512, 1024],
        1,
        1,
    ],
    'one data point' => [
        '#DIV/0!',
        [1],
        [32],
        1,
        3,
    ],
    'no difference' => [
        '#DIV/0!',
        [1, 2, 3],
        [2, 3, 4],
        2,
        1,
    ],
    'unequal variance, no variation' => [
        '#DIV/0!',
        [2, 2, 2],
        [2, 2],
        2,
        3,
    ],
    'equal variance, no variation' => [
        '#DIV/0!',
        [2, 2, 2],
        [2, 2],
        2,
        2,
    ],
    'tails is 3' => [
        '#NUM!',
        [1, 2, 4],
        [3, 5, 8],
        3,
        1,
    ],
    'type is 4' => [
        '#NUM!',
        [1, 2, 4],
        [3, 5, 8],
        2,
        4,
    ],
    'tails is not a number' => [
        '#VALUE!',
        [1, 2, 4],
        [3, 5, 8],
        'x',
        1,
    ],
];
