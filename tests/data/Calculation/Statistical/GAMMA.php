<?php

declare(strict_types=1);

return [
    [1.329340388179, 2.5],
    [0.267866128861, -3.75],
    [9.513507698669, 0.1],
    [1.0, 1.0],
    [0.886226925453, 1.5],
    [1.3293403881791, 2.5],
    [17.837861981813, 4.8],
    [52.342777784553, 5.5],
    'Zero value' => ['#NUM!', 0.0],
    'Negative integer value' => ['#NUM!', -1],
    'Negative value -0.5' => [-3.544907701811, -0.5],
    'Negative value -0.6' => [-3.696932572929, -0.6],
    'Negative value -2.5' => [-0.945308720483, -2.5],
    'Negative value -4.2' => [-0.164061050478, -4.2],
    'Negative value too far below zero' => ['#NUM!', -200.5],
    ['#VALUE!', 'NAN'],
];
