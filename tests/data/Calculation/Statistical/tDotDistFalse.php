<?php

declare(strict_types=1);

return [
    [
        0.246526054,
        0.9726775350120389,
        60,
    ],
    'negative value' => [
        0.05984790643563141,
        -1.959999998, 60,
    ],
    [
        0.23036198922913867,
        1, 10,
    ],
    [
        0.05736069661390933,
        2, 25,
    ],
    'test 2 derived from Perl suite 2-tail' => [
        0.0018685887727939731,
        6.251, 3,
    ],
    'issue 4167' => [
        0.07274011592342915,
        1.8373862310371, 1,
    ],
    [
        0.25270396336615836,
        0.509525, 1,
    ],
    [
        0.29593300757148816,
        -0.7, 8,
    ],
    [
        '#VALUE!',
        'NaN', 10,
    ],
    [
        '#VALUE!',
        1, 'NaN',
    ],
    [
        0.23036198922913867,
        -1, 10,
    ],
    [
        '#NUM!',
        1, 0,
    ],
    'largest degrees before any overflow' => [
        0.24161636187841494,
        1, 341,
    ],
    'the gamma function itself overflows' => [
        0.24161842562418073,
        1, 343,
    ],
    'an intermediate product overflows' => [
        0.24161739676479481,
        1, 342,
    ],
    'zero with many degrees' => [
        0.39884255731385816,
        0, 1000,
    ],
    'negative value with many degrees' => [
        0.058529428361493743,
        -1.96, 1000,
    ],
    'close to the normal distribution' => [
        0.017529420643109394,
        2.5, 100000,
    ],
];
