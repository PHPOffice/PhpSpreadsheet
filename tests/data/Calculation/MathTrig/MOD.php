<?php

declare(strict_types=1);

return [
    [
        2,
        19,
        17,
    ],
    [
        -7,
        19,
        -13,
    ],
    [
        0,
        34,
        17,
    ],
    [
        '#DIV/0!',
        34,
        0,
    ],
    [
        1,
        3,
        2,
    ],
    [
        1,
        -3,
        2,
    ],
    [
        -1,
        3,
        -2,
    ],
    [
        -1,
        -3,
        -2,
    ],
    [
        1.2,
        2.5,
        1.3,
    ],
    [
        '#VALUE!', // had been 0, which was wrong
        '',
        1,
    ],
    'negative dividend is a multiple of positive divisor' => [0, -4, 2],
    'positive dividend is a multiple of negative divisor' => [0, 4, -2],
    'negative dividend is a multiple of negative divisor' => [0, -4, -2],
    'negative dividend, divisor 1' => [0, -1, 1],
    'negative float is a multiple of divisor' => [0, -7.5, 2.5],
    'negative float is not a multiple of divisor' => [1.25, -3.75, 2.5],
    'positive float, negative divisor' => [-1.25, 3.75, -2.5],
    [0, null, 5],
    [0, false, 5],
    [1, true, 5],
    ['#VALUE!', 'XYZ', 2],
    ['#VALUE!', 2, 'XYZ'],
    ['exception', 2],
    ['exception'],
];
