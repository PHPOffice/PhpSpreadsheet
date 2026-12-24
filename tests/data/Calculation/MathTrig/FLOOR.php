<?php

declare(strict_types=1);

return [
    [2, '2.5, 1'],
    [-2, '-2.5, -2'],
    [-4, '-2.5, 2'],
    [0.0, '0.0, 1'],
    ['#NUM!', '2.5, -2'],
    [-4, '-2.5, 2'],
    ['#DIV/0!', '123.456, 0'],
    [1.5, '1.5, 0.1'],
    [0.23, '0.234, 0.01'],
    ['exception', '123.456'],
    ['#VALUE!', '"ABC", 1'],
    [15, '"17", "3"'],
    [16, '19, 4'],
    [0, ',1'],
    [0, 'false,1'],
    [1, 'true,1'],
    ['#VALUE!', '"", 1'],
    [1, 'A2, 1'],
    [2, 'A3, 1'],
    [-4, 'A4, 1'],
    [-6, 'A5, 1'],
    'multiple of significance' => [0.3, '0.3, 0.1'],
    'multiple of significance other than power of 10' => [4.35, '4.35, 0.05'],
    'negative multiple of significance' => [-0.3, '-0.3, -0.1'],
    'just below multiple of significance' => [0.2, '0.2999999, 0.1'],
    '15 digits just below multiple of significance' => [2.0, '2.99999999999999, 1'],
];
