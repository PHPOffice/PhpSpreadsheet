<?php

declare(strict_types=1);

return [
    'no arguments' => ['exception'],
    'one argument' => ['exception', 'ABC'],
    ['#VALUE!', 'ABC', 'DEF'],
    ['ABCABCABC', 'ABC', 3],
    ['ABCABC', 'ABC', 2.2],
    ['', 'ABC', 0],
    ['TRUETRUE', true, 2],
    ['111', 1, 3],
    ['δύο δύο ', 'δύο ', 2],
    ['#VALUE!', 'ABC', -1],
    'result way too long' => ['#VALUE!', 'A', 2_000_000_000],
    'result too long' => ['#VALUE!', 'A', 32768],
    'result just fits' => [str_repeat('A', 32767), 'A', 32767],
    'propagate NUM' => ['#NUM!', '=SQRT(-1)', 5],
    'propagate REF' => ['#REF!', '=sheet99!A1', 5],
    'null string' => ['', '', 5],
    'empty cell as count' => ['', 'ABC', null],
    'boolean as count' => ['ABC', 'ABC', true],
    'propagate error in count' => ['#NUM!', 'ABC', '=SQRT(-1)'],
];
