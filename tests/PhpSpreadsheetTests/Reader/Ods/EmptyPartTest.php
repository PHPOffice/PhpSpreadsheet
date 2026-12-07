<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Ods;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\TestCase;
use ZipArchive;

class EmptyPartTest extends TestCase
{
    public function testEmptySettingsPart(): void
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->setCellValue('A1', 'kept');
        $filename = (string) tempnam(sys_get_temp_dir(), 'ods');
        IOFactory::createWriter($spreadsheet, 'Ods')->save($filename);
        $spreadsheet->disconnectWorksheets();

        $zip = new ZipArchive();
        self::assertTrue($zip->open($filename));
        self::assertNotFalse($zip->getFromName('settings.xml'));
        $zip->addFromString('settings.xml', '');
        $zip->close();

        try {
            $reloaded = IOFactory::createReader('Ods')->load($filename);
            self::assertSame('kept', $reloaded->getActiveSheet()->getCell('A1')->getValue());
            $reloaded->disconnectWorksheets();
        } finally {
            unlink($filename);
        }
    }
}
