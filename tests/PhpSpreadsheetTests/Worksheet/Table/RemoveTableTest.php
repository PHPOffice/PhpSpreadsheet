<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Worksheet\Table;

use PhpOffice\PhpSpreadsheet\Worksheet\Table;

class RemoveTableTest extends SetupTeardown
{
    private const INITIAL_RANGE = 'H2:O256';

    public function testRemoveTable(): void
    {
        $sheet = $this->getSheet();

        $table = new Table(self::INITIAL_RANGE);
        $table->setName('Table1');
        $sheet->addTable($table);

        self::assertCount(1, $sheet->getTableCollection());

        $sheet->removeTableByName('table1'); // case-insensitive
        self::assertCount(0, $sheet->getTableCollection());
    }

    public function testRemoveCollection(): void
    {
        $sheet = $this->getSheet();

        $table = new Table(self::INITIAL_RANGE);
        $table->setName('Table1');
        $sheet->addTable($table);

        self::assertCount(1, $sheet->getTableCollection());

        $sheet->removeTableCollection();
        self::assertCount(0, $sheet->getTableCollection());
    }
}
