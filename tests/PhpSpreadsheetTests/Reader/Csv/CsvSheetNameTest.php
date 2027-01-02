<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Csv;

use PhpOffice\PhpSpreadsheet\Reader\Csv;
use PhpOffice\PhpSpreadsheet\Shared\File;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CsvSheetNameTest extends TestCase
{
    private string $filename = '';

    protected function tearDown(): void
    {
        if ($this->filename !== '') {
            unlink($this->filename);
            $this->filename = '';
        }
    }

    #[DataProvider('providerFileName')]
    public function testSheetNameIsFileName(string $expected, string $name): void
    {
        $this->filename = File::sysGetTempDir() . "/$name.csv";
        file_put_contents($this->filename, 'a,b');
        $reader = new Csv();
        $reader->setSheetNameIsFileName(true);
        $spreadsheet = $reader->load($this->filename);
        self::assertSame($expected, $spreadsheet->getActiveSheet()->getTitle());
        $spreadsheet->disconnectWorksheets();
    }

    /** @return array<string, array{string, string}> */
    public static function providerFileName(): array
    {
        return [
            'more than 31 characters' => ['phpspreadsheet sheet name test ', 'phpspreadsheet sheet name test with a long name'],
            'more than 31 bytes' => ['2026년_한국어_매출보고서_최종본', '2026년_한국어_매출보고서_최종본'],
            'more than 31 characters, not ASCII' => [str_repeat('가', 31), str_repeat('가', 40)],
        ];
    }
}
