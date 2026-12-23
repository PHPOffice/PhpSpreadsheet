<?php

declare(strict_types=1);

return [
    [
        '1000',
        '1000',
    ],
    [
        '1000',
        '1 000',
    ],
    [
        '1000',
        '$1 000',
    ],
    [
        '#VALUE!',
        '£1 000',
    ],
    [
        '1.1',
        '1.1',
    ],
    [
        '1000.1',
        '1 000.1',
    ],
    [
        '#VALUE!',
        '13 Monkeys',
    ],
    [
        '41640',
        '1-Jan-2014',
    ],
    [
        '0.524259259259259',
        '12:34:56',
    ],
    [
        '0.11527777777778',
        '2:46 AM',
    ],
    'no arguments' => ['exception'],
    'bool argument' => ['#VALUE!', false],
    'null argument' => ['0', null],
    'issue 3574 null string invalid' => ['#VALUE!', ''],
    'issue 3574 blank string invalid' => ['#VALUE!', '  '],
    'issue 3574 non-blank numeric string okay' => [2, ' 2 '],
    'issue 3574 non-blank non-numeric string invalid' => ['#VALUE!', ' x '],
    'issue 4996 product spec with decimal must not become a date' => ['#VALUE!', '5V 2.1A - EU Wall Adaptor'],
    'issue 4996 product spec without decimal already invalid' => ['#VALUE!', '5V 1A - EU Wall Adaptor'],
    'issue 4996 named date still valid' => ['46283', '18 Sep 2026'],
    'issue 4996 us named date still valid' => ['46283', 'Sep 18, 2026'],
    'issue 4996 ordinal named date still valid' => ['46283', '18th Sep 2026'],
    'date and time keeps the date' => [46085.416666666667, '2026-03-04 10:00'],
    'us date and time keeps the date' => [46387.416666666667, '12/31/2026 10:00'],
    'named date and pm time keeps the date' => [46085.770833333333, 'March 4, 2026 6:30 PM'],
    'pm time without a date stays a time' => [0.9375, '10:30 PM'],
    'percentage' => [0.5, '50%'],
    'negative percentage with spaces' => [-0.125, ' -12.5 % '],
    'percentage with thousands separator' => [12.34, '1 234%'],
    'percent sign alone invalid' => ['#VALUE!', '%'],
    'two percent signs invalid' => ['#VALUE!', '50%%'],
    'minus before currency' => [-1234.5, '-$1 234.50'],
    'minus and spaces before currency' => [-5, ' - $ 5 '],
    'plus before currency' => [5, '+$5'],
    'minus with currency at the end' => [-5, '-5 $'],
    'parentheses' => [-100, '(100)'],
    'parentheses with currency' => [-1000, '($1 000.00)'],
    'parentheses with currency at the end' => [-5, ' ( 5 $ ) '],
    'minus before other currency invalid' => ['#VALUE!', '-£5'],
    'minus before and after currency invalid' => ['#VALUE!', '-$-5'],
    'minus in parentheses invalid' => ['#VALUE!', '(-5)'],
    'minus before parentheses invalid' => ['#VALUE!', '-(5)'],
    'unclosed parenthesis invalid' => ['#VALUE!', '(5'],
    'empty parentheses invalid' => ['#VALUE!', '()'],
    'minus and currency without number invalid' => ['#VALUE!', '-$'],
];
