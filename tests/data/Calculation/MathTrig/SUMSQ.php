<?php

declare(strict_types=1);

return [
    [
        25,
        3,
        4,
    ],
    [
        39,
        5,
        2,
        1,
        3,
    ],
    [
        66,
        5,
        2,
        1,
        6,
    ],
    [
        10,
        1,
        3,
    ],
    [
        30,
        1,
        3,
        2,
        4,
    ],
    [
        83,
        3,
        5,
        7,
    ],
    [
        14,
        1,
        2,
        3,
    ],
    [14, 1, '2', 3],
    [14, 1, '=2', 3],
    [14, 1, '="2"', 3],
    [10, 1, 'X', 3], // error if entered in formula, but not in cell
    [10, 1, '', 3], // error if entered in formula, but not in cell
    [13, false, 2, 3],
    [5, 1, 2, true],
    ['#DIV/0!', 1, '=1/0', 3],
    [5, 1, 2, null],
    [10, 1, null, 3, null],
];
