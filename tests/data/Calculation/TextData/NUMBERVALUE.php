<?php

declare(strict_types=1);

return [
    [
        1234567.89,
        '1,234,567.890',
    ],
    [
        1234567.89,
        '1 234 567,890', ',', ' ',
    ],
    [
        -1234567.89,
        '-1 234 567,890', ',', ' ',
    ],
    [
        '#VALUE!',
        '1 234 567,890-', ',', ' ',
    ],
    [
        '#VALUE!',
        '1,234,567.890,123',
    ],
    [
        '#VALUE!',
        '1.234.567.890,123',
    ],
    [
        1234567.890,
        '1.234.567,890', ',', '.',
    ],
    [
        '#VALUE!',
        '1.234.567,89',
    ],
    [
        12345.6789,
        '1,234,567.89%',
    ],
    [
        123.456789,
        '1,234,567.89%%',
    ],
    [
        1.23456789,
        '1,234,567.89%%%',
    ],
    [
        '#VALUE!',
        '1,234,567.89-%',
    ],
    'no arguments' => ['exception'],
    'boolean argument' => ['#VALUE!', true],
    'slash as group separator' => [1234567.1, '1/234/567.1', '.', '/'],
    'slash as decimal separator' => [1234567.1, '1,234,567/1', '/', ','],
    'issue 3574 null string treated as 0' => [0, '', ',', ' '],
    'issue 3574 one or more spaces treated as 0' => [0, '   ', ',', ' '],
    'issue 3574 non-blank numeric string okay' => [2, ' 2 ', ',', ' '],
    'issue 3574 non-blank non-numeric string invalid' => ['#VALUE!', ' x ', ',', ' '],
    'group separator without decimal separator' => [1234567, '1,234,567'],
    'group separator without decimal separator, custom separators' => [1234567, '1.234.567', ',', '.'],
    'percentage without decimal separator' => [0.5, '50%'],
    'double percentage without decimal separator' => [0.0009, '9%%'],
    'group separator and percentage without decimal separator' => [12.34, '1,234%'],
    'spaces around and in the middle of the text' => [3000, ' 3 000 '],
    'spaces next to the separators' => [1234.5, '1, 234 .5'],
    'space as decimal separator' => [35, '3 5', ' ', ','],
    'multiple spaces as decimal separator' => [35, '3  5', ' ', ','],
];
