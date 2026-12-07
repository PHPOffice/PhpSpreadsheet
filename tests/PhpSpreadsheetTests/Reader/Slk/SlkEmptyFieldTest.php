<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Slk;

use PhpOffice\PhpSpreadsheet\Reader\Slk;
use PHPUnit\Framework\TestCase;

class SlkEmptyFieldTest extends TestCase
{
    public function testTrailingSemicolonIsNotAWarning(): void
    {
        $slk = "ID;PWXL;N;E\nP;PGeneral;\nF;P0;DG0G8;M255;\nB;Y2;X2;D0 0 1 1\nC;Y1;X1;K\"a\";\nC;X2;K1.5;\nE\n";
        $filename = (string) tempnam(sys_get_temp_dir(), 'slk');
        file_put_contents($filename, $slk);
        $warnings = [];
        set_error_handler(function (int $errno, string $errstr) use (&$warnings): bool {
            $warnings[] = $errstr;

            return true;
        });

        try {
            $spreadsheet = (new Slk())->load($filename);
            $info = (new Slk())->listWorksheetInfo($filename);
            self::assertSame([], $warnings);
            $sheet = $spreadsheet->getActiveSheet();
            self::assertSame('a', $sheet->getCell('A1')->getValue());
            self::assertEquals(1.5, $sheet->getCell('B1')->getValue());
            self::assertNotEmpty($info);
            $spreadsheet->disconnectWorksheets();
        } finally {
            restore_error_handler();
            unlink($filename);
        }
    }
}
