<?php

declare(strict_types=1);

use PhpOffice\PhpSpreadsheet\Calculation\Information\ExcelError;

return [
    'normal' => ['101100101', '357'],
    'plus sign' => ['101100101', '+357'],
    'plus sign with . but no decimals' => ['101100101', '+357.'],
    'plus sign with . and decimals' => ['101100101', '+357.12'],
    'leading and trailing spaces' => ['101100101', '   357.12    '],
    'spaces after sign' => ['101100101', '+ 357 '],
    '4 places' => ['1001', 9, 4],
    '8 places' => ['00001001', 9, 8],
    'places supplied as float' => ['001001', 9, 6.75],
    'places negative' => [ExcelError::NAN(), 9, -1],
    'places non-numeric' => [ExcelError::VALUE(), 9, 'ABC'],
    'normal #2' => ['11110110', '246'],
    'too large' => [ExcelError::NAN(), '12345'],
    'way too large' => [ExcelError::NAN(), '123456789'],
    'decimals are ignored' => ['1111011', '123.45'],
    'zero' => ['0', '0'],
    'invalid digit' => [ExcelError::VALUE(), '3579A'],
    'Ods accepts true, Excel/Gnumeric do not' => [ExcelError::VALUE(), true],
    'Ods accepts false, Excel/Gnumeric do not' => [ExcelError::VALUE(), false],
    'negative #1' => ['1110011100', '-100'],
    'negative #2' => ['1110010101', '-107'],
    'lowest negative' => ['1000000000', '-512'], // lowest negative
    'highest positive' => ['111111111', '511'], // highest positive
    'one more than highest positive' => [ExcelError::NAN(), '512'],
    'one less than lowest negative' => [ExcelError::NAN(), '-513'],
    'four places' => ['0011', 3, 4],
    'zero places not allowed' => [ExcelError::NAN(), 3, 0],
    'negative places not allowed' => [ExcelError::NAN(), 3, -1],
    'no more than 10 places' => [ExcelError::NAN(), 3, 14],
    'result is longer than places' => [ExcelError::NAN(), 3, 1],
    'result fits' => ['11', 3, 2],
    'always 10 places for negative numbers even if places says otherwise' => ['1110011100', '-100', 3],
    'non-numeric places' => [ExcelError::VALUE(), '-100', 'ABC'],
];
