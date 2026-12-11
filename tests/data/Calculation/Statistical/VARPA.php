<?php

declare(strict_types=1);

return [
    [
        678.84,
        [1345, 1301, 1368, 1322, 1310, 1370, 1318, 1350, 1303, 1299],
    ],
    [
        0.25,
        [true, false],
    ],
    [
        0.222222222222,
        [true, false, 1],
    ],
    'values with a large common offset' => [
        0.66666666666667,
        [1000000001, 1000000002, 1000000003],
    ],
];
