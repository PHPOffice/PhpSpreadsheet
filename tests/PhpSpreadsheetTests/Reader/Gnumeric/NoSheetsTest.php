<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Gnumeric;

use PhpOffice\PhpSpreadsheet\Reader\Gnumeric;
use PHPUnit\Framework\TestCase;

class NoSheetsTest extends TestCase
{
    public function testFileWithoutSheetsElement(): void
    {
        $xml = '<?xml version="1.0"?><gnm:Workbook xmlns:gnm="http://www.gnumeric.org/v10.dtd"><gnm:SheetNameIndex/></gnm:Workbook>';
        $filename = (string) tempnam(sys_get_temp_dir(), 'gnm');
        file_put_contents($filename, (string) gzencode($xml));
        $warnings = [];
        set_error_handler(function (int $errno, string $errstr) use (&$warnings): bool {
            $warnings[] = $errstr;

            return true;
        });

        try {
            $spreadsheet = (new Gnumeric())->load($filename);
            self::assertSame([], $warnings);
            self::assertGreaterThanOrEqual(0, $spreadsheet->getSheetCount());
            $spreadsheet->disconnectWorksheets();
        } finally {
            restore_error_handler();
            unlink($filename);
        }
    }
}
