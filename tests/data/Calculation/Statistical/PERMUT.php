<?php

declare(strict_types=1);

use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;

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
    'factorial of first argument overflows' => [
        39800,
        200, 2,
    ],
    'largest factorial operand plus one' => [
        171,
        171, 1,
    ],
    'nothing chosen from a large set' => [
        1,
        200, 0,
    ],
    'nothing chosen from an empty set' => [
        1,
        0, 0,
    ],
    'result exceeds integer range' => [
        3.068518756254966E+93,
        100, 50,
    ],
    'result exceeds float range' => [
        ExcelError::NAN(),
        200, 150,
    ],
    'huge arguments' => [
        ExcelError::NAN(),
        1000000000, 900000000,
    ],
    'negative first argument' => [
        ExcelError::NAN(),
        -1, -2,
    ],
    'negative second argument' => [
        0,
        5, -1,
    ],
    'negative second argument with large first argument' => [
        ExcelError::NAN(),
        200, -1,
    ],
];
