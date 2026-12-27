<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Xls;

use PhpOffice\PhpSpreadsheet\Reader\Xls;
use PHPUnit\Framework\TestCase;

class ExternalNamesTest extends TestCase
{
    /**
     * Has links to names in Rates.xls (Rate, Band) and Discounts.xls (Discount),
     * an add-in function (EDATE), a DDE item (GOLD), and a name of its own (GstRate)
     * that a formula refers to in the same way.
     */
    private const FILE = 'tests/data/Reader/XLS/externalnames.xls';

    private const FORMULAS = [
        'C1' => '=A1*Rate',
        'D1' => '=A1*Discount',
        'E1' => '=EDATE(B1,1)',
        'F1' => '=A1*GstRate',
        'G1' => '=GOLD',
    ];

    public function testNamesInFormulas(): void
    {
        $reader = new Xls();
        $spreadsheet = $reader->load(self::FILE);
        $sheet = $spreadsheet->getSheetByNameOrThrow('Bill');

        $formulas = [];
        foreach (array_keys(self::FORMULAS) as $coordinate) {
            $formulas[$coordinate] = $sheet->getCell($coordinate)->getValue();
        }
        self::assertSame(self::FORMULAS, $formulas);
        self::assertEquals(1200, $sheet->getCell('C1')->getOldCalculatedValue());

        $spreadsheet->disconnectWorksheets();
    }

    public function testReaderUsedTwice(): void
    {
        $reader = new Xls();
        $reader->load(self::FILE)->disconnectWorksheets();
        $spreadsheet = $reader->load(self::FILE);
        $sheet = $spreadsheet->getSheetByNameOrThrow('Bill');

        self::assertSame('=A1*Discount', $sheet->getCell('D1')->getValue());

        $spreadsheet->disconnectWorksheets();
    }
}
