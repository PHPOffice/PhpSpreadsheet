<?php

declare(strict_types=1);

namespace PhpOffice\PhpSpreadsheetTests\Reader\Xlsx;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;
use ZipArchive;

/**
 * Reader must not throw TypeError/ValueError (or warn) when ids, indexes
 * and relationship targets in a damaged file point to nothing.
 */
class MalformedReferencesTest extends TestCase
{
    private string $filename = '';

    protected function tearDown(): void
    {
        if ($this->filename !== '') {
            unlink($this->filename);
            $this->filename = '';
        }
    }

    /** @param array<string, array{string, string}> $replacements zip part => [search regex, replacement] */
    private function build(array $replacements): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'x');
        $sheet->getComment('A1')->setAuthor('me')->getText()->createTextRun('note');
        $drawing = new MemoryDrawing();
        $image = imagecreatetruecolor(4, 4);
        self::assertNotFalse($image);
        $drawing->setImageResource($image);
        $drawing->setRenderingFunction(MemoryDrawing::RENDERING_PNG);
        $drawing->setMimeType(MemoryDrawing::MIMETYPE_PNG);
        $drawing->setCoordinates('C3');
        $drawing->setWorksheet($sheet);
        $sheet->getColumnDimension('B')->setWidth(20);
        $sheet->getStyle('B:B')->getFont()->setBold(true);
        $sheet->getRowDimension(1)->setRowHeight(30);
        $this->filename = (string) tempnam(sys_get_temp_dir(), 'mr');
        IOFactory::createWriter($spreadsheet, 'Xlsx')->save($this->filename);
        $spreadsheet->disconnectWorksheets();

        $zip = new ZipArchive();
        self::assertTrue($zip->open($this->filename));
        foreach ($replacements as $part => [$search, $replace]) {
            $xml = (string) $zip->getFromName($part);
            $new = preg_replace($search, $replace, $xml, 1, $count);
            self::assertSame(1, $count, "$part: $search not found");
            $zip->addFromString($part, (string) $new);
        }
        $zip->close();

        return $this->filename;
    }

    /** @return array<string, array{array<string, array{string, string}>}> */
    public static function providerDamage(): array
    {
        return [
            'drawing relationship id unknown' => [['xl/worksheets/sheet1.xml' => ['/<drawing r:id="[^"]*"/', '<drawing r:id="rId99"']]],
            'comment author id out of range' => [['xl/comments1.xml' => ['/authorId="\d+"/', 'authorId="9999"']]],
            'column style index out of range' => [['xl/worksheets/sheet1.xml' => ['/<col ([^>]*)style="\d+"/', '<col $1style="65535"']]],
            'row style index out of range' => [['xl/worksheets/sheet1.xml' => ['/<row /', '<row s="65535" customFormat="1" ']]],
            'empty relationship target' => [['_rels/.rels' => ['/Target="docProps\/core.xml"/', 'Target=""']]],
        ];
    }

    /** @param array<string, array{string, string}> $damage */
    #[DataProvider('providerDamage')]
    public function testDamagedReferenceDoesNotThrowOrWarn(array $damage): void
    {
        $file = $this->build($damage);
        $warnings = [];
        set_error_handler(function (int $errno, string $errstr) use (&$warnings): bool {
            if ((error_reporting() & $errno) === 0) {
                return false; // silenced with @
            }
            $warnings[] = $errstr;

            return true;
        });

        try {
            $spreadsheet = IOFactory::createReader('Xlsx')->load($file);
        } finally {
            restore_error_handler();
        }
        self::assertSame('x', $spreadsheet->getActiveSheet()->getCell('A1')->getValue());
        self::assertSame([], $warnings);
        $spreadsheet->disconnectWorksheets();
    }

    public function testEmptyPathIsNotFoundInArchive(): void
    {
        $file = $this->build([]);
        $zip = new ZipArchive();
        self::assertTrue($zip->open($file));
        $reader = new Xlsx();
        $method = new ReflectionMethod($reader, 'fileExistsInArchive');
        self::assertFalse($method->invoke($reader, $zip, ''));
        self::assertTrue($method->invoke($reader, $zip, 'xl/workbook.xml'));
        $zip->close();
    }
}
