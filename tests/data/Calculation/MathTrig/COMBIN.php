<?php

declare(strict_types=1);

// NumObjs, NumInSet, Result

return [
    [
        35,
        7,
        3,
    ],
    [
        28,
        8,
        2,
    ],
    [
        56,
        8,
        3,
    ],
    [
        70,
        8,
        4,
    ],
    [
        161700,
        100,
        3,
    ],
    [
        '#NUM!',
        -7,
        -10,
    ],
    [
        '#NUM!',
        -7,
        10,
    ],
    [
        '#NUM!',
        7,
        -10,
    ],
    [
        '#NUM!',
        2,
        3,
    ],
    [
        1,
        2,
        2,
    ],
    [
        2,
        2,
        1,
    ],
    [
        1,
        2,
        0,
    ],
    [
        1,
        2.5,
        2,
    ],
    [
        '#VALUE!',
        'ABCD',
        2,
    ],
    [
        '#VALUE!',
        3,
        'EFGH',
    ],
    [
        252,
        10,
        5,
    ],
    [
        120,
        10,
        3,
    ],
    [
        20349,
        21,
        5,
    ],
    [
        6,
        6,
        1,
    ],
    [
        15,
        6,
        2,
    ],
    [
        20,
        6,
        3,
    ],
    [
        15,
        6,
        4,
    ],
    [
        6,
        6,
        5,
    ],
    [
        1,
        6,
        6,
    ],
    [
        '#NUM!',
        6,
        7,
    ],
    [1, 0, 0],
    ['#NUM!', 0, 1],
    ['#VALUE!', 1, true],
    ['#VALUE!', 1, null],
    ['#NUM!', 1E+20, 1],
    'factorial too large for a float' => [19900, 200, 2],
    'many combinations' => [8637487551, 255, 5],
    'result too large for a float' => ['#NUM!', 1100, 550],
    'fractions are truncated' => [10, 5.1, 2.9],
];
