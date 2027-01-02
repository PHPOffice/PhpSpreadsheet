<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Worksheet;

use PhpOffice\PhpSpreadsheet\Worksheet\Pane;
use PHPUnit\Framework\TestCase;

class PaneTest extends TestCase
{
    public function testSetters(): void
    {
        $pane = new Pane('topRight', 'A1', 'A1');
        $pane->setSqref('B2:C3')->setActiveCell('B2');

        self::assertSame('topRight', $pane->getPosition());
        self::assertSame('B2:C3', $pane->getSqref());
        self::assertSame('B2', $pane->getActiveCell());
    }
}
