<?php

return [
    'wrap cols simple' => [
        [
            [1, 3],
            [2, 4],
        ],
        '=WRAPCOLS({1,2,3,4}, 2)',
    ],
    'wrap cols with padding' => [
        [
            [1, 3, "#N/A"],
            [2, 4, "#N/A"],
        ],
        '=WRAPCOLS({1,2,3,4}, 3)',
    ],
    'wrap cols single element' => [
        [
            [5],
        ],
        '=WRAPCOLS(5, 2)',
    ],
    'wrap cols error non‑numeric count' => [
        '#VALUE!',
        '=WRAPCOLS({1,2,3}, "x")',
    ],
    'wrap cols error count < 1' => [
        '#NUM!',
        '=WRAPCOLS({1,2,3}, 0)',
    ],
    'wrap cols vector column input' => [
        [
            [1, 3],
            [2, 4],
        ],
        '=WRAPCOLS({{1},{2},{3},{4}}, 2)',
    ],
];