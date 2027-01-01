<?php

declare(strict_types=1);

return [
    [
        5,
        5, 1,
    ],
    [
        20,
        5, 2,
    ],
    [
        60,
        5, 3,
    ],
    [
        120,
        5, 4,
    ],
    [
        120,
        5, 5,
    ],
    [
        970200,
        100, 3,
    ],
    [
        6,
        3, 2,
    ],
    [
        720,
        6, 6,
    ],
    [
        5040,
        7, 6,
    ],
    [
        151200,
        10, 6,
    ],
    [
        10068347520,
        49, 6,
    ],
    [
        '#NUM!',
        2, 3,
    ],
    [
        '#NUM!',
        1, 2,
    ],
    [
        '#VALUE!',
        49, 'NaN',
    ],
    'factorial too large for a float' => [39800, 200, 2],
    'result too large for a float' => ['#NUM!', 171, 171],
    'negative number in set' => ['#NUM!', 5, -1],
    'result exceeds integer range' => [3.068518756254966E+93, 100, 50],
    'large integer result is exact' => [4776187457321280000, 55, 11],
];
