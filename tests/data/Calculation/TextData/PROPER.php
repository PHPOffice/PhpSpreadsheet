<?php

declare(strict_types=1);

return [
    [
        'Mark Baker',
        'MARK BAKER',
    ],
    [
        'Buenos Días',
        'BUENOS DÍAS',
    ],
    [
        'Καλημερα',
        'ΚΑΛΗΜΕΡΑ',
    ],
    [
        'Доброе Утро',
        'ДОБРОЕ УТРО',
    ],
    [
        'True',
        true,
    ],
    [
        'False',
        false,
    ],
    'letter after a period' => [
        'Hello.There',
        'HELLO.THERE',
    ],
    'letter after an apostrophe' => [
        "Don'T O'Neil",
        "don't o'neil",
    ],
    'letter after a digit' => [
        '76Budget',
        '76BudGet',
    ],
    'letters after other separators' => [
        '2-Way Street, A:B_C/D',
        '2-WAY STREET, a:b_c/d',
    ],
    'accented letters after a hyphen' => [
        'École-Élève',
        'ÉCOLE-ÉLÈVE',
    ],
    'error code unchanged' => [
        '#VALUE!',
        '#VALUE!',
    ],
    'no argument' => ['exception'],
];
