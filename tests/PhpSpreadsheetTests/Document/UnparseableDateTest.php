<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Document;

use PhpOffice\PhpSpreadsheet\Document\Properties;
use PhpOffice\PhpSpreadsheet\Reader\Html;
use PHPUnit\Framework\TestCase;

class UnparseableDateTest extends TestCase
{
    public function testSetCreatedWithText(): void
    {
        $before = time();
        $properties = new Properties();
        $properties->setCreated('not a date');
        self::assertGreaterThanOrEqual($before, (int) $properties->getCreated());
        $properties->setModified('1d black;}');
        self::assertGreaterThanOrEqual($before, (int) $properties->getModified());
    }

    public function testHtmlMetaWithUnparseableDate(): void
    {
        $html = '<html><head><meta name="created" content="whenever"><meta name="modified" content="d black;}"></head><body><table><tr><td>a</td></tr></table></body></html>';
        $spreadsheet = (new Html())->loadFromString($html);
        self::assertSame('a', $spreadsheet->getActiveSheet()->getCell('A1')->getValue());
        $spreadsheet->disconnectWorksheets();
    }
}
