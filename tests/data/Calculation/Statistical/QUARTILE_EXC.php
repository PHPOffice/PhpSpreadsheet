<?php

declare(strict_types=1);

return [
    'Microsoft example 1' => [
        15,
        [6, 7, 15, 36, 39, 40, 41, 42, 43, 47, 49],
        1,
    ],
    'Microsoft example 3' => [
        43,
        [6, 7, 15, 36, 39, 40, 41, 42, 43, 47, 49],
        3,
    ],
    'median' => [
        40,
        [6, 7, 15, 36, 39, 40, 41, 42, 43, 47, 49],
        2,
    ],
    'interpolated 1' => [
        7.25,
        [7, 8, 9, 10],
        1,
    ],
    'interpolated 3' => [
        9.75,
        [7, 8, 9, 10],
        3,
    ],
    'quart is truncated' => [
        7.25,
        [7, 8, 9, 10],
        1.9,
    ],
    'quart = 0' => [
        '#NUM!',
        [6, 7, 15, 36, 39, 40, 41, 42, 43, 47, 49],
        0,
    ],
    'quart = 4' => [
        '#NUM!',
        [6, 7, 15, 36, 39, 40, 41, 42, 43, 47, 49],
        4,
    ],
    'negative quart' => [
        '#NUM!',
        [6, 7, 15, 36, 39, 40, 41, 42, 43, 47, 49],
        -1,
    ],
    'too few values for quart 1' => [
        '#NUM!',
        [7, 8],
        1,
    ],
    'two values median' => [
        7.5,
        [7, 8],
        2,
    ],
    'no numbers' => [
        '#NUM!',
        ['A', 'B'],
        2,
    ],
    'quart is not a number' => [
        '#VALUE!',
        [6, 7, 15, 36, 39, 40, 41, 42, 43, 47, 49],
        'X',
    ],
];
