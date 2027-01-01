<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Writer\Xls;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheetTests\Functional\AbstractFunctional;

class DocumentPropertiesTest extends AbstractFunctional
{
    public function testNonAsciiProperties(): void
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setTitle('Übersicht')
            ->setCreator('Jürgen')
            ->setKeywords('日本語')
            ->setCategory('Größe'); // stored in DocumentSummaryInformation, the others in SummaryInformation

        $reloadedSpreadsheet = $this->writeAndReload($spreadsheet, 'Xls');
        $spreadsheet->disconnectWorksheets();
        $properties = $reloadedSpreadsheet->getProperties();
        self::assertSame('Übersicht', $properties->getTitle());
        self::assertSame('Jürgen', $properties->getCreator());
        self::assertSame('日本語', $properties->getKeywords());
        self::assertSame('Größe', $properties->getCategory());
        $reloadedSpreadsheet->disconnectWorksheets();
    }
}
