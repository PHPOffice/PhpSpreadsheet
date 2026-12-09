<?php

return [
    'wrap rows simple' => [
        [
            [1, 2],
            [3, 4],
        ],
        '=WRAPROWS({1,2,3,4}, 2)',
    ],
    'wrap rows with padding' => [
        [
            [1, 2, "#N/A"],
            [3, 4, "#N/A"],
        ],
        '=WRAPROWS({1,2,3,4}, 3)',
    ],
    'wrap rows single element' => [
        [
            [5],
        ],
        '=WRAPROWS(5, 2)',
    ],
    'wrap rows error non‑numeric count' => [
        '#VALUE!',
        '=WRAPROWS({1,2,3}, "x")',
    ],
    'wrap rows error count < 1' => [
        '#NUM!',
        '=WRAPROWS({1,2,3}, 0)',
    ],
    'wrap rows vector column input' => [
        [
            [1, 2],
            [3, 4],
        ],
        '=WRAPROWS({{1},{2},{3},{4}}, 2)',
    ],
];