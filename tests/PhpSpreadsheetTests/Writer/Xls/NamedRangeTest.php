<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Writer\Xls;

use PhpOffice\PhpSpreadsheet\NamedRange;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheetTests\Functional\AbstractFunctional;
use PHPUnit\Framework\Attributes\DataProvider;

class NamedRangeTest extends AbstractFunctional
{
    #[DataProvider('providerValue')]
    public function testValue(string $value, string $expectedSheet, string $expectedValue): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet()->setTitle('First');
        $spreadsheet->createSheet()->setTitle("It's second");
        $spreadsheet->addNamedRange(new NamedRange('GLOBAL_NAME', $sheet, $value));
        $spreadsheet->addNamedRange(new NamedRange('LOCAL_NAME', $sheet, $value, true));
        $reloaded = $this->writeAndReload($spreadsheet, 'Xls');
        $spreadsheet->disconnectWorksheets();

        $globalName = $reloaded->getNamedRange('GLOBAL_NAME');
        self::assertNotNull($globalName);
        self::assertFalse($globalName->getLocalOnly());
        self::assertSame($expectedSheet, $globalName->getWorksheet()?->getTitle());
        self::assertSame($expectedValue, $globalName->getValue());

        $localName = $reloaded->getNamedRange('LOCAL_NAME', $reloaded->getSheetByNameOrThrow('First'));
        self::assertNotNull($localName);
        self::assertTrue($localName->getLocalOnly());
        self::assertSame($expectedSheet, $localName->getWorksheet()?->getTitle());
        self::assertSame($expectedValue, $localName->getValue());
        $reloaded->disconnectWorksheets();
    }

    public static function providerValue(): array
    {
        return [
            'cell' => ['$B$1', 'First', '$B$1'],
            'cell, equal sign' => ['=$B$1', 'First', '$B$1'],
            'range, equal sign' => ['=$B$1:$C$3', 'First', '$B$1:$C$3'],
            'other sheet' => ["'It''s second'!\$B\$1", "It's second", '$B$1'],
            'other sheet, equal sign' => ["='It''s second'!\$B\$1:\$C\$3", "It's second", '$B$1:$C$3'],
        ];
    }
}
