<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Xlsx;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\TestCase;
use ZipArchive;

class DamagedThemeTest extends TestCase
{
    public function testThemeWithoutColorScheme(): void
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->setCellValue('A1', 'kept');
        $filename = (string) tempnam(sys_get_temp_dir(), 'theme');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save($filename);
        $spreadsheet->disconnectWorksheets();

        $zip = new ZipArchive();
        self::assertTrue($zip->open($filename));
        $theme = (string) $zip->getFromName('xl/theme/theme1.xml');
        self::assertStringContainsString('<a:clrScheme', $theme);
        $damaged = preg_replace('~<a:clrScheme.*?</a:clrScheme>~s', '', $theme);
        self::assertNotNull($damaged);
        self::assertNotSame($theme, $damaged);
        $zip->addFromString('xl/theme/theme1.xml', $damaged);
        $zip->close();

        try {
            $reloaded = IOFactory::createReader('Xlsx')->load($filename);
            self::assertSame('kept', $reloaded->getActiveSheet()->getCell('A1')->getValue());
            $reloaded->disconnectWorksheets();
        } finally {
            unlink($filename);
        }
    }

    public function testSharedStringIndexOutOfRange(): void
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->setCellValue('A1', 'text');
        $filename = (string) tempnam(sys_get_temp_dir(), 'sst');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save($filename);
        $spreadsheet->disconnectWorksheets();

        $zip = new ZipArchive();
        self::assertTrue($zip->open($filename));
        $sheet = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $damaged = preg_replace('~(<c r="A1"[^>]*t="s"[^>]*><v>)\d+(</v>)~', '${1}99${2}', $sheet);
        self::assertNotNull($damaged);
        self::assertNotSame($sheet, $damaged);
        $zip->addFromString('xl/worksheets/sheet1.xml', $damaged);
        $zip->close();

        $warnings = [];
        set_error_handler(function (int $errno, string $errstr) use (&$warnings): bool {
            $warnings[] = $errstr;

            return true;
        });

        try {
            $reloaded = IOFactory::createReader('Xlsx')->load($filename);
            self::assertSame([], $warnings);
            self::assertSame('', (string) $reloaded->getActiveSheet()->getCell('A1')->getValue());
            $reloaded->disconnectWorksheets();
        } finally {
            restore_error_handler();
            unlink($filename);
        }
    }
}
