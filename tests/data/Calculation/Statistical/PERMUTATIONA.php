<?php

declare(strict_types=1);

use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;

return [
    [
        5,
        5, 1,
    ],
    [
        2,
        2.2, 1.1,
    ],
    [
        5,
        5.1, 1.9,
    ],
    [
        1,
        1, 2,
    ],
    [
        '#NUM!',
        -1, 2,
    ],
    [
        '#NUM!',
        1, -2,
    ],
    [
        '#VALUE!',
        'NaN', 31,
    ],
    [
        '#VALUE!',
        49, 'NaN',
    ],
    'result exceeds integer range' => [
        1.2676506002282294E+30,
        2, 100,
    ],
    'result exceeds float range' => [
        ExcelError::NAN(),
        200, 150,
    ],
];
