<?php

declare(strict_types=1);

use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;

return [
    '8 ones' => ['11111111', 'FF'],
    '9 ones' => ['111111111', '1fF'],
    'lowest negative' => ['1000000000', 'FFFFfFFe00'],
    'negative out of range' => [ExcelError::NAN(), 'FFFFFFFDFF'],
    'highest positive' => ['111111111', '01FF'],
    'positive out of range' => [ExcelError::NAN(), '200'],
    'positive out of range leading 0' => [ExcelError::NAN(), '0200'],
    'all hex out of range' => [ExcelError::NAN(), 'ABCD'],
    'mixed 0s and 1s' => ['110101011', '01AB'],
    'mixed 0s and 1s #2' => ['11110110', 'F6'],
    'mixed 0s and 1s #3' => ['10110111', 'B7'],
    'require 8 bits in output' => ['00001111', 'F', 8],
    'way out of range' => [ExcelError::NAN(), '123456789'],
    'fractional portion not allowed' => [ExcelError::NAN(), '123.45'],
    'zero' => ['0', '0'],
    'invalid character' => [ExcelError::NAN(), 'G3579A'],
    'true not allowed' => [ExcelError::VALUE(), true],
    'false not allowed' => [ExcelError::VALUE(), false],
    ['01010', 'A', 5],
    'places 0 cannot be less than 1' => [ExcelError::NAN(), 'A', 0],
    'places negative cannot be less than 1' => [ExcelError::NAN(), 'A', -1],
    'places cannot be greater than 10' => [ExcelError::NAN(), 'A', 14],
    'number of bits equired is less than places' => [ExcelError::NAN(), 'A', 3],
    'number of bits required is okay' => ['1010', 'A', 4],
    'always 10 bits for negative numbers even if places has a different value' => ['1000000000', 'FFFFFFFE00', 3],
];
