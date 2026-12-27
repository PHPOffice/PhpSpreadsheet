<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Xls;

use PhpOffice\PhpSpreadsheet\Reader\Xls;
use PHPUnit\Framework\TestCase;

class ConnectorRulesTest extends TestCase
{
    /**
     * The drawing data is longer than 8224 bytes and ends with the rules of a connector
     * (MsofbtSolverContainer), which are in a CONTINUE record after the last OBJ record.
     */
    public function testConnectorRulesInContinueRecord(): void
    {
        $reader = new Xls();
        $spreadsheet = $reader->load('tests/data/Reader/XLS/connector.rules.xls');
        $sheet = $spreadsheet->getActiveSheet();

        self::assertSame('Below the boxes', $sheet->getCell('A1')->getValue());
        $drawings = $sheet->getDrawingCollection();
        self::assertCount(1, $drawings);
        self::assertSame('F3', $drawings[0]?->getCoordinates());

        $spreadsheet->disconnectWorksheets();
    }
}
