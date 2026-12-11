<?php

declare(strict_types=1);

return [
    [
        26.0545581424825,
        [1345, 1301, 1368, 1322, 1310, 1370, 1318, 1350, 1303, 1299],
    ],
    [
        '#DIV/0!',
        ['A', 'B', 'C'],
    ],
    [
        '#DIV/0!',
        [true, false],
    ],
    [
        0.0,
        [true, false, 1],
    ],
    'values with a large common offset' => [
        0.81649658092773,
        [1000000001, 1000000002, 1000000003],
    ],
];
