<?php

declare(strict_types=1);

// rate, values, result

return [
    [
        1188.4434123352,
        0.10,
        -10000,
        3000,
        4200,
        6800,
    ],
    [
        41922.061554931999,
        0.08,
        8000,
        9200,
        10000,
        12000,
        14500,
    ],
    [
        36250.534912984003,
        0.08,
        8000,
        9200,
        10000,
        12000,
        14500,
        -9000,
    ],
    [
        12678.677633095,
        0.05,
        2000,
        2400,
        2900,
        3500,
        4100,
    ],
    'rate of -1 divides by zero' => [
        '#DIV/0!',
        -1,
        1,
        2,
    ],
    'rate of -1 with a zero value' => [
        '#DIV/0!',
        -1,
        0,
    ],
    'rate is text' => [
        '#VALUE!',
        'abc',
        1,
        2,
    ],
    'rate is an error' => [
        '#N/A',
        '=NA()',
        1,
        2,
    ],
    'rate of -2' => [
        1,
        -2,
        1,
        2,
    ],
    'rate is an empty cell' => [
        3,
        null,
        1,
        2,
    ],
    'rate is TRUE' => [
        1,
        true,
        1,
        2,
    ],
];
