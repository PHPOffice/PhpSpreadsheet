<?php

declare(strict_types=1);

return [
    'Microsoft example' => [
        4,
        94,
        [89, 88, 92, 101, 94, 97, 95],
    ],
    'ascending without ties' => [
        3,
        92,
        [89, 88, 92, 101, 94, 97, 95],
        1,
    ],
    'tie of two' => [
        2.5,
        3.5,
        [7, 3.5, 3.5, 2, 1],
    ],
    'tie of two ascending' => [
        3.5,
        3.5,
        [7, 3.5, 3.5, 2, 1],
        1,
    ],
    'tie of three' => [
        2,
        5,
        [5, 5, 5, 1],
    ],
    'tie of three ascending' => [
        3,
        5,
        [5, 5, 5, 1],
        1,
    ],
    'all equal' => [
        2.5,
        3,
        [3, 3, 3, 3],
    ],
    'explicit descending' => [
        2.5,
        3.5,
        [7, 3.5, 3.5, 2, 1],
        0,
    ],
    'any other order is ascending' => [
        3.5,
        3.5,
        [7, 3.5, 3.5, 2, 1],
        -2,
    ],
    'text is ignored' => [
        2.5,
        3.5,
        [7, 3.5, 'ONE', 'UNO', 3.5, 1, 2],
    ],
    'not in the list' => [
        '#N/A',
        1.5,
        [7, 3.5, 3.5, 2, 1],
    ],
    'no numbers' => [
        '#N/A',
        1,
        ['A', 'B'],
    ],
    'number is text' => [
        '#VALUE!',
        'X',
        [1, 2, 3],
    ],
];
